<?php

declare(strict_types=1);

namespace Simplify\EggUpdates\Services;

use App\Enums\EggFormat;
use App\Models\Allocation;
use App\Models\Egg;
use App\Models\Node;
use App\Models\Server;
use App\Models\User;
use App\Repositories\Daemon\DaemonFileRepository;
use App\Repositories\Daemon\DaemonServerRepository;
use App\Services\Eggs\Sharing\EggImporterService;
use App\Services\Servers\ServerCreationService;
use App\Services\Servers\ServerDeletionService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Simplify\EggUpdates\Models\EggTest;
use Simplify\EggUpdates\Models\EggUpdate;

/**
 * "Test first": before an egg that servers use is updated, the new definition is imported as a separate copy and a
 * test server is made from it, owned by a root admin, on a temporary port above the ranges hosts forward to players.
 * Only when that server installs and starts (Wings reports it running once the egg's "done" line shows) is the real
 * egg updated, with exactly the tested definition. Test server, port and copy are removed either way. One test runs
 * at a time; the scheduler moves it on every minute.
 */
final class EggTester
{
    /** Start of the external id of test servers. Simplify leaves these servers out of its lists. */
    public const MARK = 'simplify-egg-check-';

    /** Large Steam games download tens of gigabytes and take minutes to start the first time. */
    private const INSTALL_SECONDS = 30 * 60;

    private const START_SECONDS = 10 * 60;

    /** One run holds the lock at most this long: far longer than its requests to the update link and Wings take. */
    private const LOCK_SECONDS = 5 * 60;

    /** Temporary test ports: above the usual game ranges, below the ephemeral range. */
    public const PORTS = [45000, 45999];

    /** Test servers only listen on the node itself. */
    public const IP = '127.0.0.1';

    /** Log lines kept of a failed test, for Explain: as many as Wings gives of the console. */
    public const LOG_LINES = 100;

    /** What a test server gets at least; more when the egg's servers get more. */
    private const MEMORY = 2048;

    private const DISK = 8192;

    private const CPU = 200;

    public static function isTestServer(?Server $server): bool
    {
        return $server !== null && str_starts_with((string) $server->external_id, self::MARK);
    }

    /** Queues a test of the egg's published update; it starts right away when no other test runs. */
    public static function queue(Egg $egg): Result
    {
        EggTest::query()->firstOrCreate(['egg_id' => $egg->id], ['stage' => EggTest::QUEUED, 'stage_at' => now()]);
        EggUpdate::for($egg->id)->fill(['test_ok' => null, 'test_reason' => null, 'test_log' => null, 'tested_at' => null])->save();
        self::tick();

        return new Result(true, __('simplify-eggupdates::egg-updates.tests.queued', ['egg' => $egg->name]));
    }

    /** The running test of a test server, or null for any other server. */
    public static function testOf(?Server $server): ?EggTest
    {
        return self::isTestServer($server) ? EggTest::query()->where('server_id', $server->id)->first() : null;
    }

    /** The egg a test server tests, or null for any other server. */
    public static function testedEgg(?Server $server): ?Egg
    {
        $test = self::testOf($server);

        return $test === null ? null : Egg::query()->find($test->egg_id);
    }

    /**
     * Force kill on the test server's page: the test stops now, as a failed test. The egg keeps its version, root
     * admins are told, and the test server, its port and the copy are removed.
     */
    public static function kill(Server $server): ?Result
    {
        $test = self::testOf($server);
        if ($test === null) {
            return null;
        }
        $egg = Egg::query()->find($test->egg_id);
        self::finish($test, false, __('simplify-eggupdates::egg-updates.tests.killed'), $server);

        return new Result(true, __('simplify-eggupdates::egg-updates.tests.kill_done', ['egg' => $egg->name ?? '']));
    }

    /** Retry on the test server's page: removes this test server and tests the egg again on a fresh copy. */
    public static function retry(Server $server): ?Result
    {
        $test = self::testOf($server);
        if ($test === null) {
            return null;
        }
        $egg = Egg::query()->find($test->egg_id);
        self::cleanUp($test);
        $test->delete();

        return $egg === null ? null : self::queue($egg);
    }

    public static function stage(Egg $egg): ?string
    {
        return EggTest::query()->where('egg_id', $egg->id)->value('stage');
    }

    public static function busy(): bool
    {
        return EggTest::query()->exists();
    }

    /**
     * Called every minute, and when a test is queued: moves the running test on, or starts the next one. One run at a
     * time: a queued test stays queued while its test server is made, so a second run (the scheduler's minute during a
     * click on Test first, or two clicks) would start it again and leave a test server behind (EU-B6). A run that
     * finds another one busy does nothing; the next minute goes on.
     *
     * @return list<string>
     */
    public static function tick(): array
    {
        $lock = Cache::lock('simplify-eggupdates.test', self::LOCK_SECONDS);
        if (! $lock->get()) {
            return [];
        }
        try {
            $running = EggTest::query()->where('stage', '!=', EggTest::QUEUED)->first();
            if ($running === null) {
                return self::next();
            }
            try {
                return self::advance($running);
            } catch (\Throwable $exception) {
                report($exception);

                return self::finish($running, false, __('simplify-eggupdates::egg-updates.tests.not_followed', ['reason' => Definition::reason($exception)]));
            }
        } finally {
            $lock->release();
        }
    }

    /** @return list<string> */
    private static function next(): array
    {
        $test = EggTest::query()->where('stage', EggTest::QUEUED)->orderBy('id')->first();
        if ($test === null) {
            return [];
        }
        $egg = Egg::query()->find($test->egg_id);
        if ($egg === null) {
            $test->delete();

            return [];
        }
        try {
            self::begin($test, $egg);
        } catch (\Throwable $exception) {
            report($exception);
            $reason = $exception instanceof ValidationException
                ? __('simplify-eggupdates::egg-updates.tests.needs_value', ['fields' => implode(' ', array_merge(...array_values($exception->errors())))])
                : Definition::reason($exception);
            self::cleanUp($test);
            $test->delete();
            self::remember($egg, false, __('simplify-eggupdates::egg-updates.tests.not_made', ['reason' => $reason]));
            Notifier::rootAdmins(
                __('simplify-eggupdates::egg-updates.tests.not_tested_title', ['egg' => $egg->name]),
                __('simplify-eggupdates::egg-updates.tests.not_tested_body', ['reason' => $reason]),
                'warning',
            );

            return [$egg->name.': '.$reason];
        }

        return [__('simplify-eggupdates::egg-updates.tests.installing', ['egg' => $egg->name])];
    }

    /** Imports a copy of the new definition and makes the test server on a temporary port. */
    private static function begin(EggTest $test, Egg $egg): void
    {
        $remote = RemoteEgg::fetch($egg);
        $definition = RemoteEgg::parse($remote->content, $remote->format);
        // A fresh uuid and a new model, so the import never touches the real egg.
        unset($definition['uuid']);
        $definition['name'] = __('simplify-eggupdates::egg-updates.tests.copy_name', ['egg' => $egg->name]);
        $copy = app(EggImporterService::class)->fromContent(json_encode($definition, JSON_THROW_ON_ERROR), EggFormat::JSON, new Egg);
        $test->fill(['copy_egg_id' => $copy->id, 'content' => $remote->content, 'format' => $remote->format->name, 'hash' => $remote->hash])->save();

        $owner = User::query()->get()->first(fn (User $user) => $user->isRootAdmin());
        if ($owner === null) {
            throw new RuntimeException(__('simplify-eggupdates::egg-updates.tests.no_owner'));
        }
        // Pelican lets admins place servers beyond a node's limits, so a busy node is often full on paper only. A test
        // server runs a few minutes, so such a node still takes it, preferably one that already runs this egg.
        $nodes = Node::query()->get()->reject(fn (Node $node) => $node->isUnderMaintenance());
        $size = self::size($egg);
        $node = $nodes->first(fn (Node $node) => $node->isViable($size['memory'], $size['disk'], $size['cpu']))
            ?? $nodes->first(fn (Node $node) => $node->servers()->where('egg_id', $egg->id)->exists())
            ?? $nodes->first();
        if ($node === null) {
            throw new RuntimeException(__('simplify-eggupdates::egg-updates.tests.no_node'));
        }
        $allocation = self::allocation($node);
        $test->fill(['allocation_id' => $allocation->id])->save();

        $server = app(ServerCreationService::class)->handle([
            'external_id' => self::MARK.$egg->id.'-'.now()->getTimestamp(),
            'name' => __('simplify-eggupdates::egg-updates.tests.server_name', ['egg' => $egg->name]),
            'description' => __('simplify-eggupdates::egg-updates.tests.server_description'),
            'owner_id' => $owner->id,
            'node_id' => $node->id,
            'allocation_id' => $allocation->id,
            'egg_id' => $copy->id,
            'environment' => TestEnvironment::for($copy, $egg),
            'image' => TestEnvironment::image($copy->docker_images ?? [], TestEnvironment::usedImages($egg)),
            'memory' => $size['memory'],
            'swap' => 0,
            'disk' => $size['disk'],
            'io' => 500,
            'cpu' => $size['cpu'],
            'database_limit' => 0,
            'allocation_limit' => 0,
            'backup_limit' => 0,
            'oom_killer' => false,
            'skip_scripts' => false,
            'start_on_completion' => false,
        ]);
        $test->fill(['server_id' => $server->id, 'stage' => EggTest::INSTALLING, 'stage_at' => now()])->save();
    }

    /**
     * The largest memory, disk and CPU of the egg's servers, and at least the defaults, so a game that needs 30 GB
     * fits. Unlimited (0) on any server stays unlimited.
     *
     * @return array{memory: int, disk: int, cpu: int}
     */
    private static function size(Egg $egg): array
    {
        /** @var Collection<int, Server> $servers */
        $servers = $egg->servers()->get(['memory', 'disk', 'cpu']);
        $largest = fn (string $field, int $least) => $servers->contains(fn (Server $server) => (int) $server->{$field} === 0) && $servers->isNotEmpty()
            ? 0
            : max($least, (int) $servers->max($field));

        return ['memory' => $largest('memory', self::MEMORY), 'disk' => $largest('disk', self::DISK), 'cpu' => $largest('cpu', self::CPU)];
    }

    /**
     * A free port in the test range, made for this test only, on 127.0.0.1: nobody outside the node can join a test
     * server, so no player ever plays on a server whose EULA Test first accepted. Wings binds 127.0.0.1 to its own
     * Docker interface (or not at all with ISPN), never to a public address. A port in the range is taken on any of
     * the node's addresses, because Docker cannot bind a port twice.
     */
    private static function allocation(Node $node): Allocation
    {
        $taken = Allocation::query()->where('node_id', $node->id)->whereBetween('port', self::PORTS)->pluck('port')->all();
        $port = self::freePort($taken);
        if ($port === null) {
            throw new RuntimeException(__('simplify-eggupdates::egg-updates.tests.no_port', ['from' => self::PORTS[0], 'to' => self::PORTS[1]]));
        }

        return Allocation::query()->create(['node_id' => $node->id, 'ip' => self::IP, 'port' => $port]);
    }

    /** The highest port of the test range that is not taken, or null. */
    public static function freePort(array $taken): ?int
    {
        $taken = array_flip(array_map('intval', $taken));
        for ($port = self::PORTS[1]; $port >= self::PORTS[0]; $port--) {
            if (! isset($taken[$port])) {
                return $port;
            }
        }

        return null;
    }

    /** @return list<string> */
    private static function advance(EggTest $test): array
    {
        $server = $test->server_id ? Server::query()->find($test->server_id) : null;
        if ($server === null) {
            return self::finish($test, false, __('simplify-eggupdates::egg-updates.tests.deleted'));
        }
        // Null once installed; otherwise a ServerState such as installing or install_failed.
        $status = $server->status?->value;
        $age = $test->stage_at?->diffInSeconds(now()) ?? 0;
        if ($test->stage === EggTest::INSTALLING) {
            if (in_array($status, ['install_failed', 'reinstall_failed'], true)) {
                return self::failed($test, $server, __('simplify-eggupdates::egg-updates.tests.not_installed'));
            }
            if ($status === null) {
                self::acceptEula($server);
                app(DaemonServerRepository::class)->setServer($server)->power('start')->throw();
                $test->fill(['stage' => EggTest::STARTING, 'stage_at' => now()])->save();

                return [__('simplify-eggupdates::egg-updates.tests.starting', ['egg' => $server->name])];
            }

            return $age > self::INSTALL_SECONDS ? self::failed($test, $server, __('simplify-eggupdates::egg-updates.tests.install_slow')) : [];
        }
        $state = app(DaemonServerRepository::class)->setServer($server)->getDetails()['state'] ?? 'unknown';
        if ($state === 'running') {
            return self::finish($test, true, '');
        }
        if ($state === 'offline' && $age > 30) {
            return self::failed($test, $server, __('simplify-eggupdates::egg-updates.tests.stopped'));
        }

        return $age > self::START_SECONDS ? self::failed($test, $server, __('simplify-eggupdates::egg-updates.tests.start_slow')) : [];
    }

    /**
     * Ends the test of a test server that failed by itself. A test server never gets a token or password of the egg's
     * servers; when it ran without one that they fill in, the reason says that too: the failure is then most likely
     * just that, and the admin can do nothing about it.
     *
     * @return list<string>
     */
    private static function failed(EggTest $test, Server $server, string $reason): array
    {
        $egg = Egg::query()->find($test->egg_id);
        $copy = $test->copy_egg_id ? Egg::query()->find($test->copy_egg_id) : null;
        if ($egg !== null && $copy !== null && TestEnvironment::lacksSecret($copy, $egg)) {
            $reason = __('simplify-eggupdates::egg-updates.tests.own_value', ['reason' => $reason]);
        }

        return self::finish($test, false, $reason, $server);
    }

    /**
     * An egg with the EULA feature (such as Paper) stops on its first start until the EULA is accepted. Real servers
     * ask for it at their first start; this temporary test server, which nobody plays on, accepts it itself.
     */
    private static function acceptEula(Server $server): void
    {
        if (in_array('eula', $server->egg->inherit_features ?? [], true)) {
            app(DaemonFileRepository::class)->setServer($server)->putContent('eula.txt', "eula=true\n")->throw();
        }
    }

    /**
     * Updates the egg on success and reports on failure; cleans up both ways.
     *
     * @return list<string>
     */
    private static function finish(EggTest $test, bool $ok, string $reason, ?Server $server = null): array
    {
        $egg = Egg::query()->find($test->egg_id);
        // While installing, the install log tells why; once started, the console does.
        $lines = $ok || $server === null ? [] : self::log($server, $test->stage === EggTest::INSTALLING);
        $log = mb_strimwidth(implode(' | ', array_slice($lines, -3)), 0, 300, '…');
        self::cleanUp($test);
        if ($ok && $egg !== null && $test->content !== null) {
            $format = $test->format === EggFormat::YAML->name ? EggFormat::YAML : EggFormat::JSON;
            $result = EggUpdater::update($egg, new RemoteEgg($test->content, $format, (string) $test->hash));
            $ok = $result->ok;
            $reason = $ok ? '' : $result->message;
        }
        $test->delete();
        if ($egg === null) {
            return [];
        }
        self::remember($egg, $ok, $reason, $lines);
        if ($ok) {
            Notifier::rootAdmins(
                __('simplify-eggupdates::egg-updates.tests.passed_title', ['egg' => $egg->name]),
                __('simplify-eggupdates::egg-updates.tests.passed_body'),
                'success',
            );

            return [__('simplify-eggupdates::egg-updates.tests.passed_title', ['egg' => $egg->name])];
        }
        Notifier::rootAdmins(
            __('simplify-eggupdates::egg-updates.tests.failed_title', ['egg' => $egg->name]),
            __('simplify-eggupdates::egg-updates.tests.failed_body', ['reason' => $reason])
                .($log !== '' ? ' '.__('simplify-eggupdates::egg-updates.tests.last_lines', ['lines' => $log]) : ''),
            'danger',
        );

        return [$egg->name.': '.$reason];
    }

    /** @param  list<string>  $lines  the test server's last log lines, which Explain can explain */
    private static function remember(Egg $egg, bool $ok, string $reason, array $lines = []): void
    {
        $state = EggUpdate::for($egg->id);
        if ($state->exists || ! $ok) {
            $state->fill(['test_ok' => $ok, 'test_reason' => $ok ? null : $reason, 'test_log' => $ok || $lines === [] ? null : $lines, 'tested_at' => now()])->save();
        }
    }

    /** Removes the test server, its port and the imported copy. */
    private static function cleanUp(EggTest $test): void
    {
        $server = $test->server_id ? Server::query()->find($test->server_id) : null;
        // Only ever the test server itself, never a server that took its id.
        if (self::isTestServer($server)) {
            try {
                app(DaemonServerRepository::class)->setServer($server)->power('kill');
            } catch (\Throwable) {
                // Already stopped, or Wings is unreachable: the forced delete below still removes it from the panel.
            }
            try {
                app(ServerDeletionService::class)->withForce()->handle($server);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
        if ($test->allocation_id) {
            Allocation::query()->whereKey($test->allocation_id)->whereNull('server_id')->delete();
        }
        $copy = $test->copy_egg_id ? Egg::query()->find($test->copy_egg_id) : null;
        if ($copy !== null && ! Server::query()->where('egg_id', $copy->id)->exists()) {
            $copy->delete();
        }
    }

    /**
     * The last lines of the test server's install log or console, read from Wings before the server is removed.
     *
     * @return list<string>
     */
    private static function log(Server $server, bool $installing): array
    {
        try {
            $wings = app(DaemonServerRepository::class)->setServer($server);

            return self::lines($installing
                ? $wings->getInstallLogs()
                : (array) $wings->getHttpClient()->get("/api/servers/{$server->uuid}/logs", ['size' => self::LOG_LINES])->throw()->json('data'));
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * The last LOG_LINES lines that are not empty, oldest first.
     *
     * @param  string|array<mixed>  $log  a log as text, or the console as lines
     * @return list<string>
     */
    public static function lines(string|array $log): array
    {
        $lines = preg_split('/\R/', is_array($log) ? implode("\n", array_map('strval', $log)) : $log) ?: [];
        $lines = array_values(array_filter(array_map('rtrim', $lines), fn (string $line) => trim($line) !== ''));

        return array_slice($lines, -self::LOG_LINES);
    }
}
