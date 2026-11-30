<?php

// Pure parts of Egg Updates, without a panel: Pelican's hash, the update URL format, names in a sentence, the modes.
declare(strict_types=1);

namespace App\Enums {
    enum EggFormat
    {
        case JSON;
        case YAML;
    }
}

// Stand-ins for the cache and the clock: the cache gives a value back the way a real store would (Redis gives a number
// back as a string).

namespace Illuminate\Support\Facades {
    class Cache
    {
        public static mixed $value = null;

        public static function get(string $key): mixed
        {
            return self::$value;
        }
    }
}

namespace Illuminate\Support {
    class Carbon
    {
        public function __construct(public int $timestamp) {}

        public static function createFromTimestamp(int $timestamp): self
        {
            return new self($timestamp);
        }
    }
}

namespace {
    function __(string $key): string
    {
        return $key;
    }

    require __DIR__.'/../src/Services/Definition.php';
    require __DIR__.'/../src/Enums/Mode.php';
    require __DIR__.'/../src/Services/EggTester.php';
    require __DIR__.'/../src/Services/ServerMover.php';
    require __DIR__.'/../src/Services/TestEnvironment.php';
    require __DIR__.'/../src/Services/UpdateChecker.php';

    use App\Enums\EggFormat;
    use Illuminate\Support\Facades\Cache;
    use Simplify\EggUpdates\Enums\Mode;
    use Simplify\EggUpdates\Services\Definition;
    use Simplify\EggUpdates\Services\EggTester;
    use Simplify\EggUpdates\Services\ServerMover;
    use Simplify\EggUpdates\Services\TestEnvironment;
    use Simplify\EggUpdates\Services\UpdateChecker;

    $failures = [];
    $check = function (bool $ok, string $what) use (&$failures) {
        if (! $ok) {
            $failures[] = $what;
        }
    };

    $egg = ['meta' => ['version' => 'PLCN_v3'], 'exported_at' => '2026-10-01T10:00:00+00:00', 'name' => 'Paper'];
    $check(Definition::hash($egg) === md5(json_encode(['meta' => ['version' => 'PLCN_v3'], 'name' => 'Paper'])), 'the hash leaves out exported_at, like Pelican');
    $check(Definition::hash($egg) === Definition::hash(['exported_at' => 'another day'] + $egg), 'a new export date is not an update');
    $check(Definition::hash($egg) !== Definition::hash(['name' => 'Paper 2'] + $egg), 'a changed definition is an update');

    $check(Definition::format('https://example.com/eggs/paper/egg-paper.yaml') === EggFormat::YAML, 'yaml');
    $check(Definition::format('https://example.com/egg.YML?raw=1') === EggFormat::YAML, 'yml with a query');
    $check(Definition::format('https://example.com/egg-paper.json') === EggFormat::JSON, 'json');

    $check(Definition::names(['Paper'], 'and') === 'Paper', 'one name');
    $check(Definition::names(['Paper', 'Forge'], 'en') === 'Paper en Forge', 'two names');
    $check(Definition::names(['Paper', 'Fabric', 'Forge'], 'and') === 'Paper, Fabric and Forge', 'three names');

    $check(array_map(fn (Mode $mode) => $mode->value, Mode::cases()) === ['ask', 'auto', 'test', 'off'], 'modes');
    $check(Mode::tryFrom('nonsense') === null, 'unknown mode');
    $check(! Mode::Ask->updatesUnusedEggs() && Mode::Auto->updatesUnusedEggs() && Mode::Test->updatesUnusedEggs() && ! Mode::Off->updatesUnusedEggs(), 'auto and test update unused eggs');
    $check(Mode::Test->testsUsedEggs() && ! Mode::Auto->testsUsedEggs() && ! Mode::Ask->testsUsedEggs(), 'only test tests used eggs');

    // Test servers take the highest free port of the test range.
    $check(EggTester::freePort([]) === 45999, 'first test port');
    $check(EggTester::freePort([45999, '45998']) === 45997, 'taken test ports are skipped');
    $check(EggTester::freePort(range(45000, 45999)) === null, 'no free test port');
    $check(str_starts_with(EggTester::MARK, 'simplify-egg-check-'), 'test servers are marked for Simplify');

    // Move servers: a command or image from the previous version that the update changed follows it; own ones stay.
    $previous = ['startup_commands' => ['Default' => 'java -jar old.jar', 'Aikar' => 'java -XX:+Aikar -jar old.jar'], 'docker_images' => ['Java 17' => 'yolks:java_17', 'Java 21' => 'yolks:java_21']];
    $servers = [
        ['id' => 1, 'startup' => 'java -jar old.jar', 'image' => 'yolks:java_17'],
        ['id' => 2, 'startup' => 'java -XX:+Aikar -jar old.jar', 'image' => 'yolks:java_21'],
        ['id' => 3, 'startup' => 'my own command', 'image' => 'my/image'],
        ['id' => 4, 'startup' => 'java -jar new.jar', 'image' => 'yolks:java_21'],
    ];
    $plan = ServerMover::moves($servers, $previous, ['Default' => 'java -jar new.jar', 'Aikar' => 'java -XX:+Aikar -jar new.jar'], ['Java 21' => 'yolks:java_21', 'Java 25' => 'yolks:java_25']);
    $check($plan === [1 => ['startup' => 'java -jar new.jar', 'image' => 'yolks:java_21'], 2 => ['startup' => 'java -XX:+Aikar -jar new.jar']], 'the right servers move: '.json_encode($plan));
    $plan = ServerMover::moves([['id' => 5, 'startup' => 'old', 'image' => 'x']], ['startup' => 'old'], ['Default' => 'new'], ['Java' => 'x']);
    $check($plan === [5 => ['startup' => 'new']], 'the single startup of an older export moves to the new default');
    $check(ServerMover::moves($servers, [], ['Default' => 'x'], ['Java' => 'y']) === [], 'nothing moves without an earlier version');
    $check(ServerMover::moves([['id' => 6, 'startup' => null, 'image' => null]], $previous, [], []) === [], 'a server without command or image stays');

    $check(Definition::reason(new RuntimeException("  <b>Not found</b>\n  at the URL.  ")) === 'Not found at the URL', 'a reason is one plain line');

    // EU-B2: an empty default (FTB's modpack ID) takes the value the egg's own servers use; a filled default stays first.
    $check(TestEnvironment::order('', ['123', '45']) === ['123', '45', ''], 'an empty default takes the value the servers use: '.json_encode(TestEnvironment::order('', ['123', '45'])));
    $check(TestEnvironment::order('latest', ['1.20']) === ['latest', '1.20'], 'a filled default stays first');
    $check(TestEnvironment::order('', []) === [''], 'without servers the empty default stays');

    // A test server never gets a token, password, key or licence of the egg's own servers (Jeroen 30-11). Such a
    // variable is known by its environment name or by its name on screen, as eggs spell both in many ways.
    foreach ([['BOT_TOKEN', 'Bot token'], ['ADMIN_PASSWORD', 'Admin password'], ['STEAM_PASS', 'Steam Password'], ['API_KEY', 'CurseForge API Key'],
        ['SPOTIFY_CLIENT_SECRET', 'Spotify'], ['CFX_LICENSE', 'CFX license'], ['SRV_PW', 'Server Password'], ['STEAM_ACC', 'Steam Account Token'],
        ['BASTION_API_AUTH', 'Bastion API Auth'], ['rcon_pwd', 'Remote console'], ['RCON', 'RCON password']] as [$env, $name]) {
        $check(TestEnvironment::secret($env, $name), $env.' ('.$name.') is not seen as a secret');
    }
    foreach ([['LEVEL_NAME', 'Level Name'], ['MODPACK_ID', 'Modpack ID'], ['SERVER_JARFILE', 'Server Jar File'], ['USER_AGENT', 'User Agent'],
        ['MAX_PLAYERS', 'Max Players'], ['COMMUNITY_GAME_AUTOR', 'Community game author']] as [$env, $name]) {
        $check(! TestEnvironment::secret($env, $name), $env.' ('.$name.') is seen as a secret');
    }

    // EU-B3: the test server runs on the image the egg's servers use (CurseForge lists Java 8 first), if the new version still has it.
    $images = ['Java 8' => 'yolks:java_8', 'Java 21' => 'yolks:java_21'];
    $check(TestEnvironment::image($images, ['yolks:java_21', 'yolks:java_8']) === 'yolks:java_21', 'the test server does not use the image the servers use');
    $check(TestEnvironment::image($images, ['yolks:java_16']) === 'yolks:java_8', 'an image the new version dropped is not replaced by its default');
    $check(TestEnvironment::image($images, []) === 'yolks:java_8', 'without servers the default image is not used');

    // Settings live on the Egg updates page in Simplify, never behind a gear on Pelican's Plugins page.
    $plugin = file_get_contents(__DIR__.'/../src/SimplifyEggUpdatesPlugin.php');
    $check(! str_contains($plugin, 'HasPluginSettings'), "the plugin class has Pelican's own settings gear (HasPluginSettings)");

    // The updates live on Pelican's Eggs page (Jeroen 4-11): a block and title-bar buttons there, no menu item.
    $page = file_get_contents(__DIR__.'/../src/Filament/Admin/Pages/EggUpdates.php');
    $check(str_contains($plugin, 'ListEggs::registerCustomHeaderWidgets') && str_contains($plugin, 'ListEggs::registerCustomHeaderActions'), 'the updates are not on Pelican\'s Eggs page');
    $check(str_contains($page, '$shouldRegisterNavigation = false') && str_contains(file_get_contents(__DIR__.'/../resources/views/livewire/settings.blade.php'), 'data-simplify-save="save"'), 'Egg Updates still has a menu item, or its settings save without asking');

    // Explain: a failed test keeps the last 100 lines of the test server's log, oldest first, without empty lines.
    $log = implode("\n", array_map(fn ($n) => 'line '.$n, range(1, 150)))."\n\n";
    $check(EggTester::lines($log) === array_map(fn ($n) => 'line '.$n, range(51, 150)), 'the test log is not the last 100 lines');
    $check(EggTester::lines(["a\r\n", '', 'b']) === ['a', 'b'], 'console lines keep empty lines or line ends');
    $check(EggTester::lines('') === [], 'an empty log gives lines');
    $problems = file_get_contents(__DIR__.'/../src/Addon/EggUpdatesProblems.php') ?: '';
    $provider = file_get_contents(__DIR__.'/../src/Providers/EggUpdatesProvider.php');
    $check(str_contains($provider, "'simplify.problems'") && str_contains($problems, 'function canExplainProblem') && str_contains($problems, 'function explainProblem'), 'no problem source for Explain');
    $check(substr_count($problems, 'isRootAdmin()') >= 1 && ! str_contains($problems, 'Simplify\\Explain'), 'the problem source does not check root admins, or needs Explain');

    // EU-B8: Redis gives the time of the last check back as a string. It then counted as "never checked": the page
    // said so, and the scheduler asked every update URL again every minute.
    Cache::$value = '1796000000';
    $check(UpdateChecker::checkedAt()?->timestamp === 1796000000, 'the time of the last check that the cache gives back as a string (Redis) is not a time');
    Cache::$value = 1796000000;
    $check(UpdateChecker::checkedAt()?->timestamp === 1796000000, 'the time of the last check as a number is not kept');
    foreach ([null, '', 'yesterday', '-5', '0', 0, '17.5', 17.5, true, ['1796000000'], '99999999999999999999'] as $broken) {
        Cache::$value = $broken;
        $check(UpdateChecker::checkedAt() === null, 'a broken time of the last check ('.json_encode($broken).') counts as a time');
    }

    if ($failures !== []) {
        echo "FAIL egg updates:\n  ".implode("\n  ", $failures)."\n";
        exit(1);
    }
    echo "PASS egg updates: hash, format, names, modes, reasons, test ports, server moves, test values, no Pelican settings gear, on the Eggs page, test logs for Explain and the time of the last check\n";
}
