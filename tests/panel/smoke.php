<?php

// Loads the plugin inside a real Pelican panel: the page renders, a check finds a new version at a (fake) update URL,
// updating keeps the previous version, Put back returns it, the settings save and the scheduled command updates an egg.
// Then every function once more through the page's own buttons: each mode, Update all, Move servers with servers,
// and Test first against a fake Wings until the test server, its port and the copy are gone again.
// Run from the panel folder after `php artisan p:plugin:install simplify-eggupdates`:
// php plugins/simplify-eggupdates/tests/panel/smoke.php

use App\Contracts\Plugins\HasPluginSettings;
use App\Enums\EggFormat;
use App\Enums\ServerState;
use App\Filament\Admin\Resources\Eggs\EggResource;
use App\Filament\Admin\Resources\Eggs\Pages\ListEggs;
use App\Models\Allocation;
use App\Models\Egg;
use App\Models\Node;
use App\Models\Role;
use App\Models\Server;
use App\Models\ServerVariable;
use App\Models\User;
use App\Services\Eggs\Sharing\EggExporterService;
use App\Services\Eggs\Sharing\EggImporterService;
use App\Services\Servers\ServerDeletionService;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Table;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\Concerns\InteractsWithAuthentication;
use Illuminate\Foundation\Testing\Concerns\InteractsWithSession;
use Illuminate\Foundation\Testing\Concerns\MakesHttpRequests;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Simplify\EggUpdates\Addon\EggUpdatesAddon;
use Simplify\EggUpdates\Addon\EggUpdatesProblems;
use Simplify\EggUpdates\Enums\Mode;
use Simplify\EggUpdates\Filament\Admin\EggsTable;
use Simplify\EggUpdates\Filament\Admin\Pages\EggsList;
use Simplify\EggUpdates\Filament\Admin\Pages\EggUpdates;
use Simplify\EggUpdates\Filament\Admin\UpdatesTable;
use Simplify\EggUpdates\Filament\Admin\Widgets\EggUpdatesWidget;
use Simplify\EggUpdates\Livewire\EggUpdatesSettings;
use Simplify\EggUpdates\Livewire\TestServerActions;
use Simplify\EggUpdates\Models\EggBackup;
use Simplify\EggUpdates\Models\EggTest;
use Simplify\EggUpdates\Models\EggUpdate;
use Simplify\EggUpdates\Services\Definition;
use Simplify\EggUpdates\Services\EggTester;
use Simplify\EggUpdates\Services\EggUpdater;
use Simplify\EggUpdates\Services\RemoteEgg;
use Simplify\EggUpdates\Services\Runner;
use Simplify\EggUpdates\Services\ServerMover;
use Simplify\EggUpdates\Services\Settings;
use Simplify\EggUpdates\Services\TestEnvironment;
use Simplify\EggUpdates\Services\UpdateChecker;
use Simplify\EggUpdates\SimplifyEggUpdatesPlugin;
use Symfony\Component\Yaml\Yaml;

define('LARAVEL_START', microtime(true));
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Laravel's console handler would print an uncaught error and still exit 0, which CI reads as a pass.
set_exception_handler(function (Throwable $e) {
    echo 'FAIL uncaught '.get_class($e).': '.substr($e->getMessage(), 0, 400).' ('.basename($e->getFile()).':'.$e->getLine().")\n";
    exit(1);
});

$failed = false;
function step(string $what, callable $run): void
{
    global $failed;
    try {
        $run();
        echo "PASS $what\n";
    } catch (Throwable $e) {
        $failed = true;
        echo "FAIL $what: ".get_class($e).': '.substr($e->getMessage(), 0, 400).' ('.basename($e->getFile()).':'.$e->getLine().")\n";
    }
}
function http(User $user, string $url): TestResponse
{
    $client = new class(app())
    {
        use InteractsWithAuthentication, InteractsWithSession, MakesHttpRequests;

        public function __construct(public $app) {}
    };

    return $client->actingAs($user)->get($url);
}
/** An egg with one startup command and one image, whose update URL publishes it with $change applied. */
function remoteEgg(string $name, array &$remotes, array $change): Egg
{
    $egg = Egg::factory()->create([
        'name' => $name,
        'update_url' => 'https://eggs.example.test/'.Str::slug($name).'.json',
        'startup_commands' => ['Default' => 'java -jar old.jar'],
        'docker_images' => ['Java 17' => 'ghcr.io/smoke/java:17'],
    ]);
    $remotes[Str::slug($name)] = array_replace(json_decode(app(EggExporterService::class)->handle($egg->id, EggFormat::JSON), true), $change);

    return $egg;
}
/** The table of Pelican's Eggs page as Egg Updates' EggsList makes it for this user. */
function eggsTable(User $user): Table
{
    auth()->setUser($user);
    $page = new EggsList;
    $table = $page->table(Table::make($page));
    // A page made by hand is not one of Livewire's; this keeps the next Livewire::test from seeing it.
    if (method_exists(app('livewire'), 'flushState')) {
        app('livewire')->flushState();
    }

    return $table;
}

/** Runs one of Egg Updates' buttons in an egg's row of Pelican's Eggs table, as its confirmation does. */
function eggsTableAction(User $user, string $name, Egg $egg): void
{
    $action = collect(eggsTable($user)->getRecordActions())->first(fn ($action) => $action->getName() === $name);
    must($action !== null, 'no '.$name.' in the row');
    must($action->record($egg)->isVisible(), $name.' is not shown for '.$egg->name);
    $action->call();
}

/** @return list<string> titles of the user's notifications in Pelican's bell */
function bell(User $user): array
{
    return $user->fresh()->notifications()->get()->map(fn ($notification) => (string) ($notification->data['title'] ?? ''))->all();
}
function must(bool $ok, string $why): void
{
    if (! $ok) {
        throw new RuntimeException($why);
    }
}
/** Pelican's Eggs page, searched on "Smoke", while an egg that a server uses has an update link that keeps failing. */
function eggsPageWithDeadLink(User $admin): string
{
    $egg = Egg::factory()->create(['name' => 'Smoke Dead Link']);
    $server = Server::factory()->create(['egg_id' => $egg->id]);
    // The factory gives the server a random port, sometimes one in the test range. This page is also opened after the
    // steps start counting what Test first leaves behind, where such a port counted as left behind.
    Allocation::query()->whereKey($server->allocation_id)->update(['port' => EggTester::PORTS[0] - 1]);
    EggUpdate::for($egg->id)->forceFill(['link_failures' => EggUpdate::LINK_FAILURES, 'link_error' => '404 Not Found', 'link_failed_at' => now()])->save();
    EggsTable::reset();
    $html = Livewire::actingAs($admin)->test(EggsList::class)->searchTable('Smoke')->assertHasNoErrors()->html();
    // As at the start of a request: the Updates block only shows while Pelican's table has no Egg Updates in it.
    EggsTable::reset();
    EggUpdate::query()->whereKey($egg->id)->delete();

    return $html;
}
/**
 * How often the text is in a table cell: outside a description, and inside one. Simplify's lists leave out every
 * description.
 *
 * @return array{int, int}
 */
function inCells(string $html, string $text): array
{
    libxml_use_internal_errors(true);
    $dom = new DOMDocument;
    $dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
    $counts = [0, 0];
    foreach ((new DOMXPath($dom))->query('//td//text()[contains(., "'.$text.'")]') as $node) {
        $inside = 0;
        for ($parent = $node->parentNode; $parent instanceof DOMElement; $parent = $parent->parentNode) {
            $inside = preg_match('/-description( |$)/', $parent->getAttribute('class')) === 1 ? 1 : $inside;
        }
        $counts[$inside]++;
    }

    return $counts;
}

$admin = User::where('email', 'smoke-egg-updates@example.com')->first()
    ?? User::factory()->create(['email' => 'smoke-egg-updates@example.com']);
$admin->syncRoles(Role::getRootAdmin());
$egg = Egg::factory()->create(['name' => 'Smoke Paper', 'update_url' => 'https://eggs.example.test/egg-smoke-paper.json']);
// The fake update URL publishes the same egg under a new name: a new version.
$remote = json_decode(app(EggExporterService::class)->handle($egg->id, EggFormat::JSON), true);
$remote['name'] = 'Smoke Paper 2';
// Further eggs publish their own definition under their slug; Smoke Paper uses $remote.
$remotes = [];
// Update URLs (by slug) that answer 404, like an egg whose maker moved or removed it.
$broken = [];
// A fake Wings for the test node: it accepts every call and reports the state set in $wings.
$wings = 'running';
Http::fake([
    'eggs.example.test/*' => function ($request) use (&$remote, &$remotes, &$broken) {
        if (in_array(basename($request->url(), '.json'), $broken, true)) {
            return Http::response('Not Found', 404);
        }

        return Http::response(json_encode($remotes[basename($request->url(), '.json')] ?? $remote));
    },
    'wings.smoke.test*' => function ($request) use (&$wings) {
        if (str_ends_with((string) parse_url($request->url(), PHP_URL_PATH), '/logs')) {
            // The console of a server that stopped, as Wings gives it: lines, at most 100.
            return Http::response(['data' => ['[Server] Starting Smoke', '', 'Error: Unable to access jarfile server.jar']]);
        }
        if (str_ends_with($request->url(), '/install-logs')) {
            return Http::response(['data' => "Pulling image from 203.0.113.40 for smoke@example.com token=s3cr3t-smoke\nInstall failed"]);
        }

        return $request->method() === 'GET' ? Http::response(['state' => $wings, 'utilization' => []]) : Http::response([], 204);
    },
]);
Filament::setCurrentPanel(Filament::getPanel('admin'));

step('the smoke user is a root admin', function () use ($admin) {
    must($admin->fresh()->isRootAdmin(), 'not a root admin');
});
step('Pelican\'s Eggs page renders without updates, without the Updates block, and Egg Updates has no menu item', function () use ($admin) {
    // This step is about a panel that never checked. On a panel that already did (the migration lab runs the
    // scheduler before this smoke) the time of that check goes first.
    cache()->forget('simplify-eggupdates.checked-at');
    $response = http($admin, EggResource::getUrl('index', panel: 'admin'));
    must($response->getStatusCode() === 200, 'HTTP '.$response->getStatusCode().($response->exception ? ': '.$response->exception->getMessage() : ''));
    must(str_contains($response->getContent(), 'Check now'), 'no Check now in the title bar of the Eggs page');
    // "Not checked yet" belongs to Egg Updates' part of Pelican's table now, not to a block above it.
    must(str_contains($response->getContent(), 'Not checked yet') && EggsTable::extended() && ! EggUpdatesWidget::canView(), 'the Eggs table has no Egg Updates, or the Updates block shows: '.EggsTable::traced());
    must(! EggUpdates::shouldRegisterNavigation(), 'Egg Updates still has its own menu item');
    $settings = http($admin, EggUpdates::getUrl(panel: 'admin'));
    must($settings->getStatusCode() === 200, 'the settings page: HTTP '.$settings->getStatusCode().($settings->exception ? ': '.$settings->exception->getMessage() : ''));
    must(str_contains($settings->getContent(), 'data-simplify-unsaved'), 'the settings form does not ask before leaving with changes');
});
step('Check now finds the new version and tells root admins', function () use ($admin, $egg) {
    Livewire::actingAs($admin)->test(ListEggs::class)->callAction('egg_updates_check')->assertHasNoErrors()->assertRedirect(EggResource::getUrl('index', panel: 'admin'));
    must(EggUpdate::query()->find($egg->id)?->found_hash !== null, 'the update was not found');
    must(cache()->get('eggs.'.$egg->uuid.'.update') === true, 'Pelican\'s own Update button does not follow');
});
step('Pelican\'s Eggs table shows the update in one list, with Egg Updates\' buttons in its row (G5)', function () use ($admin) {
    must(app(ListEggs::class) instanceof EggsList, 'Pelican\'s Eggs page is not replaced by EggsList');
    EggsTable::reset();
    $response = http($admin, EggResource::getUrl('index', panel: 'admin'));
    must($response->getStatusCode() === 200, 'HTTP '.$response->getStatusCode());
    $html = $response->getContent();
    must(str_contains($html, 'Checked ') && str_contains($html, 'Update available'), 'the update is not in Pelican\'s Eggs table');
    must(EggsTable::extended() && ! EggUpdatesWidget::canView(), 'the Updates block still shows above Pelican\'s list: '.EggsTable::traced());
    must(! str_contains($html, 'No servers · '), 'a second list of eggs is on the page');
    // A click on the page comes back under the name in the page's snapshot; that name must give EggsList again.
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $snapshots);
    $names = array_map(fn (string $snapshot) => json_decode(html_entity_decode($snapshot), true)['memo']['name'] ?? '', $snapshots[1]);
    $name = collect($names)->first(fn (string $name) => str_contains($name, 'eggs-list') || str_contains($name, 'list-eggs'));
    must($name !== null, 'no snapshot of the Eggs page: '.implode(', ', $names));
    must($name === 'simplify-eggupdates.eggs-list', 'a click on the Eggs page would reach Pelican\'s own page: '.$name);
    // EU-B5: Update and Update all have their own icon; the download icon is Pelican's Export, in the same row.
    $icons = collect([...UpdatesTable::recordActions(true), ...UpdatesTable::headerActions()])
        ->filter(fn ($action) => $action instanceof Action && (str_ends_with((string) $action->getName(), 'update') || str_ends_with((string) $action->getName(), 'update_all')))
        ->map(fn (Action $action) => $action->getIcon())->values()->all();
    must($icons === ['tabler-circle-arrow-up', 'tabler-circle-arrow-up'], 'Update shares its icon with Pelican\'s Export: '.json_encode($icons));
    // The buttons in the row are checked in the last step: a page made by hand upsets Livewire's tests after it.
});
step('without its place in Pelican\'s table the Updates block comes back, so nothing is lost', function () use ($admin) {
    EggsTable::reset();
    auth()->setUser($admin);
    must(EggUpdatesWidget::canView(), 'no Updates block when the table could not get Egg Updates');
    $html = Livewire::actingAs($admin)->test(EggUpdatesWidget::class)->html();
    must(str_contains($html, 'Smoke Paper'), 'the egg is not listed');
    // The phone cell: servers and since on one line under the name.
    must(str_contains($html, 'No servers · '), 'the phone summary is missing');
});
step('updating keeps the previous version', function () use ($egg) {
    $result = EggUpdater::update($egg);
    must($result->ok, $result->message);
    must($egg->fresh()->name === 'Smoke Paper 2', 'the egg did not change');
    must(EggBackup::query()->where('egg_id', $egg->id)->count() === 1, 'no backup kept');
    must(EggUpdate::query()->find($egg->id)->found_hash === null, 'still listed as an update');
});
step('a new check does not offer the installed version again', function () {
    must(UpdateChecker::check() === [], 'offered again');
});
step('Put back returns the previous version, held', function () use ($egg) {
    $result = EggUpdater::putBack($egg->fresh());
    must($result->ok, $result->message);
    must($egg->fresh()->name === 'Smoke Paper', 'the old name is not back');
    must(EggUpdate::query()->find($egg->id)->held === true, 'not held');
    must(EggBackup::query()->where('egg_id', $egg->id)->count() === 0, 'the used backup stays');
});
step('Test first without a node reports why and leaves nothing behind', function () use ($egg) {
    $eggs = Egg::query()->count();
    $result = EggTester::queue($egg->fresh());
    must($result->ok, $result->message);
    $state = EggUpdate::query()->find($egg->id);
    must($state->test_ok === false, 'the failed test is not remembered');
    must(EggTest::query()->doesntExist(), 'the test is still queued');
    must(Egg::query()->count() === $eggs, 'the imported copy was not removed');
    must($egg->fresh()->name === 'Smoke Paper', 'the egg changed without a test');
});
step('the settings save', function () use ($admin) {
    auth()->login($admin);
    Settings::saveForm(['mode' => 'off']);
    must(Settings::mode() === Mode::Off, 'mode not saved directly');
    // One form for both places: Simplify settings › Add-ons (settingsForm, API 8) and the own page without Simplify.
    Livewire::actingAs($admin)->test(EggUpdatesSettings::class)
        ->assertSet('data.mode', 'off')
        ->set('data.mode', 'test')
        ->call('save')
        ->assertHasNoErrors();
    must(Settings::mode() === Mode::Test, 'mode not saved from the settings form: '.Settings::mode()->value);
    must(str_contains(Livewire::actingAs($admin)->test(EggUpdatesSettings::class, ['standalone' => true])->html(), 'data-simplify-save="save"'), 'Simplify\'s Save does not reach the settings form');
    // When the eggs were last checked, as a grey line under the select, with the updates and a link to the Eggs page (EU2).
    $settings = Livewire::actingAs($admin)->test(EggUpdatesSettings::class)->html();
    must(str_contains($settings, 'data-egg-updates-checked') && (str_contains($settings, 'Checked ') || str_contains($settings, 'Not checked yet')), 'no "Checked" line under the select');
    if (UpdatesTable::available()->exists()) {
        must(str_contains($settings, EggResource::getUrl('index', panel: 'admin')), 'no link to the Eggs page with updates waiting');
    }
    // Without Simplify the gear on the Eggs page opens the settings; with a Simplify
    // before add-on API 19 they are under Settings › Add-ons. From API 19 the gear is their place there too (V71).
    $eggs = Livewire::actingAs($admin)->test(ListEggs::class);
    $elsewhere = class_exists('Simplify\Core\Addons\Addon') && ! (defined('Simplify\Core\Addons\Addon::API') && constant('Simplify\Core\Addons\Addon::API') >= 19);
    $elsewhere ? $eggs->assertActionHidden('egg_updates_settings') : $eggs->assertActionVisible('egg_updates_settings');
});
step('without Simplify the reason of a dead update link stays under the badge, as in Pelican\'s own tables', function () use ($admin) {
    if (! class_exists('Simplify\Core\Addons\Addon')) {
        must(inCells(eggsPageWithDeadLink($admin), '404 Not Found') === [0, 1], 'the reason is not under the badge, once');
    }
});
step('Simplify\'s setup asks when eggs are updated and saves it', function () use ($admin) {
    if (! class_exists('Simplify\Core\Addons\Addon')) {
        require __DIR__.'/stubs/Addon.php';
    }
    $addon = app(EggUpdatesAddon::class);
    $customer = User::where('email', 'smoke-egg-updates-customer@example.com')->first()
        ?? User::factory()->create(['email' => 'smoke-egg-updates-customer@example.com']);
    auth()->setUser($customer);
    must($addon->setupFields() === [], 'a customer gets the setup fields');
    auth()->setUser($admin);
    must(count($addon->setupFields()) === 1 && $addon->setupState() === ['mode' => 'test'], 'the setup field or value is missing');
    $addon->saveSetup(['mode' => 'ask']);
    must(Settings::mode() === Mode::Ask, 'the setup answer was not saved');
    $addon->saveSetup(['mode' => 'test']);
    must($addon->settingsForm() === EggUpdatesSettings::class, 'Simplify settings › Add-ons does not get the settings form');
    must(str_contains((string) $addon->settingsUrl(), method_exists('Simplify\Core\Filament\Admin\Pages\Settings', 'addonUrl') ? 'addon=simplify-eggupdates' : 'egg-updates'), 'the settings link is wrong: '.$addon->settingsUrl());
});
step('the scheduled command finds a newer version and updates the egg without servers', function () use (&$remote, $egg) {
    $remote['name'] = 'Smoke Paper 3';
    must(Artisan::call('simplify-eggupdates:check', ['--force' => true]) === 0, Artisan::output());
    must($egg->fresh()->name === 'Smoke Paper 3', 'not updated automatically: '.trim(Artisan::output()));
});
step('Move servers compares with the kept version', function () use ($egg) {
    must(ServerMover::previous($egg->fresh()) !== null, 'no previous version after the automatic update');
    must(ServerMover::count($egg->fresh()) === 0, 'an egg without servers has servers to move');
    $result = ServerMover::move($egg->fresh());
    must($result->ok, $result->message);
});
step('the root admin got notifications', function () use ($admin) {
    must($admin->fresh()->notifications()->count() > 0, 'no notification in the bell');
});
step('Off checks nothing, Ask only tells, Auto updates eggs no server uses', function () use ($admin, &$remotes) {
    $egg = remoteEgg('Smoke Modes', $remotes, ['name' => 'Smoke Modes 2']);
    Settings::saveForm(['mode' => 'off']);
    Runner::run();
    must(EggUpdate::query()->find($egg->id)?->found_hash === null, 'Off still checked');
    Settings::saveForm(['mode' => 'ask']);
    $before = count(bell($admin));
    Runner::run(true);
    must(EggUpdate::query()->find($egg->id)?->found_hash !== null, 'Ask did not find the update');
    must($egg->fresh()->name === 'Smoke Modes', 'Ask updated without asking');
    // One notification per new update, not one per check: the next check of the same version says nothing (EU3).
    must(count(bell($admin)) === $before + 1, 'Ask did not tell the root admin once: '.implode(' / ', bell($admin)));
    Runner::run(true);
    must(count(bell($admin)) === $before + 1, 'the same update was told twice: '.implode(' / ', bell($admin)));
    must(Runner::handle([$egg->fresh()], Mode::Auto) !== [], 'Auto did nothing');
    must($egg->fresh()->name === 'Smoke Modes 2', 'Auto did not update an egg without servers');
    // The notification names the egg as it is called after the update.
    must(in_array('Smoke Modes 2 egg updated', bell($admin), true), 'no "updated" notification: '.implode(' / ', bell($admin)));
});
step('the buttons Check now, Update all, Put back and Update on the page', function () use ($admin, &$remotes) {
    $first = remoteEgg('Smoke Alpha', $remotes, ['name' => 'Smoke Alpha 2']);
    $second = remoteEgg('Smoke Beta', $remotes, ['name' => 'Smoke Beta 2']);
    Settings::saveForm(['mode' => 'ask']);
    Livewire::actingAs($admin)->test(ListEggs::class)->callAction('egg_updates_check')->assertHasNoErrors()
        ->assertActionVisible('egg_updates_update_all')
        ->callAction('egg_updates_update_all')->assertHasNoErrors();
    must($first->fresh()->name === 'Smoke Alpha 2' && $second->fresh()->name === 'Smoke Beta 2', 'Update all left an egg behind');
    // Put back and Update in the Updates block, for when it shows; the row of Pelican's table is the last step.
    $block = Livewire::actingAs($admin)->test(EggUpdatesWidget::class);
    $block->callAction(TestAction::make('put_back')->table($first->fresh()))->assertHasNoErrors();
    must($first->fresh()->name === 'Smoke Alpha', 'Put back in the Updates block did not restore the egg');
    $block->callAction(TestAction::make('update')->table($first->fresh()))->assertHasNoErrors();
    must($first->fresh()->name === 'Smoke Alpha 2', 'Update in the Updates block did not update the egg');
});
step('Move servers on the page moves servers off the removed image and command, and keeps their own', function () use ($admin, &$remotes) {
    $egg = remoteEgg('Smoke Move', $remotes, [
        'startup_commands' => ['Default' => 'java -jar new.jar'],
        'docker_images' => ['Java 21' => 'ghcr.io/smoke/java:21'],
    ]);
    $old = Server::factory()->create(['egg_id' => $egg->id, 'startup' => 'java -jar old.jar', 'image' => 'ghcr.io/smoke/java:17']);
    $own = Server::factory()->create(['egg_id' => $egg->id, 'startup' => 'java -jar mine.jar', 'image' => 'ghcr.io/me/java:17']);
    Settings::saveForm(['mode' => 'ask']);
    Runner::run(true);
    $result = EggUpdater::update($egg->fresh());
    must($result->ok, $result->message);
    must(ServerMover::count($egg->fresh()) === 1, 'expected one server to move, got '.ServerMover::count($egg->fresh()));
    Livewire::actingAs($admin)->test(EggUpdatesWidget::class)
        ->assertActionVisible(TestAction::make('move')->table($egg->fresh()))
        ->callAction(TestAction::make('move')->table($egg->fresh()))->assertHasNoErrors();
    $old->refresh();
    must($old->startup === 'java -jar new.jar' && $old->image === 'ghcr.io/smoke/java:21', 'not moved: '.$old->startup.' '.$old->image);
    $own->refresh();
    must($own->startup === 'java -jar mine.jar' && $own->image === 'ghcr.io/me/java:17', 'a server\'s own command or image changed');
    must(ServerMover::count($egg->fresh()) === 0, 'still servers to move');
});
step('Move servers asks for a field the update made required and fills it on servers without a value', function () use ($admin, &$remotes) {
    $egg = remoteEgg('Smoke Fields', $remotes, []);
    $export = json_decode(app(EggExporterService::class)->handle($egg->id, EggFormat::JSON), true);
    $field = fn (string $env, string $default) => ['name' => Str::headline(strtolower($env)), 'description' => 'Smoke', 'env_variable' => $env, 'default_value' => $default, 'user_viewable' => true, 'user_editable' => true, 'rules' => ['required', 'string', 'max:40'], 'sort' => 1];
    // Like Paper's User Agent: required, without a default. And one with a good default, which needs nothing.
    $remotes['smoke-fields'] = array_replace($export, ['variables' => [...$export['variables'], $field('USER_AGENT', ''), $field('WORLD_TYPE', 'normal')]]);
    $empty = Server::factory()->create(['egg_id' => $egg->id, 'startup' => 'java -jar old.jar', 'image' => 'ghcr.io/smoke/java:17']);
    $own = Server::factory()->create(['egg_id' => $egg->id, 'startup' => 'java -jar old.jar', 'image' => 'ghcr.io/smoke/java:17']);
    Settings::saveForm(['mode' => 'ask']);
    Runner::run(true);
    $result = EggUpdater::update($egg->fresh());
    must($result->ok, $result->message);
    $agent = $egg->fresh()->variables()->where('env_variable', 'USER_AGENT')->firstOrFail();
    ServerVariable::query()->create(['server_id' => $own->id, 'variable_id' => $agent->id, 'variable_value' => 'mine']);
    must(array_keys(ServerMover::fields($egg->fresh())) === ['USER_AGENT'], 'asked for: '.implode(', ', array_keys(ServerMover::fields($egg->fresh()))));
    must(ServerMover::count($egg->fresh()) === 1, 'expected one server without a value, got '.ServerMover::count($egg->fresh()));
    Livewire::actingAs($admin)->test(EggUpdatesWidget::class)
        ->assertActionVisible(TestAction::make('move')->table($egg->fresh()))
        ->mountAction(TestAction::make('move')->table($egg->fresh()))
        ->set('mountedActions.0.data.USER_AGENT', 'smoke agent')
        ->callMountedAction()
        ->assertHasNoFormErrors();
    $value = fn (Server $server) => ServerVariable::query()->where('server_id', $server->id)->where('variable_id', $agent->id)->value('variable_value');
    must($value($empty) === 'smoke agent', 'not filled: '.var_export($value($empty), true));
    must($value($own) === 'mine', 'a server\'s own value changed: '.var_export($value($own), true));
    must(ServerMover::count($egg->fresh()) === 0, 'still servers to move');
});
step('an egg whose update link stopped working shows as Can\'t check, after two checks, and goes away when it works', function () use ($admin, &$remotes, &$broken) {
    $egg = remoteEgg('Smoke Broken', $remotes, []);
    remoteEgg('Smoke Broken Unused', $remotes, []);
    Server::factory()->create(['egg_id' => $egg->id]);
    $broken = ['smoke-broken', 'smoke-broken-unused'];
    $bell = count(bell($admin));
    $page = fn () => Livewire::actingAs($admin)->test(EggUpdatesWidget::class)->html();
    UpdateChecker::check();
    must(! str_contains($page(), 'Smoke Broken'), 'listed after one failed check');
    UpdateChecker::check();
    $html = $page();
    must(str_contains($html, 'Smoke Broken') && str_contains($html, '404'), 'not listed with the reason after two failed checks');
    must(! str_contains($html, 'Smoke Broken Unused'), 'an egg without servers is listed');
    must(count(bell($admin)) === $bell, 'a notification was sent');
    $broken = [];
    UpdateChecker::check();
    must(! str_contains($page(), 'Smoke Broken'), 'still listed after the link works again');
});
// Test first on a node with a fake Wings: one test that passes and one whose install fails. Both must leave no test
// server, no test port and no imported copy behind.
$node = Node::factory()->create(['fqdn' => 'wings.smoke.test']);
$tested = remoteEgg('Smoke Tested', $remotes, ['name' => 'Smoke Tested 2']);
// Required variables without a default, like the real Paper egg: one the servers already fill in, and one the new
// version adds (Paper's User Agent). The test server must still be made.
$level = $tested->variables()->create(['name' => 'Level Name', 'description' => 'Smoke', 'env_variable' => 'LEVEL_NAME', 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => ['required', 'string', 'max:64'], 'sort' => 1]);
// Like a Steam game: the server needs more than the default test size, and unlimited CPU.
$owned = Server::factory()->create(['egg_id' => $tested->id, 'node_id' => $node->id, 'memory' => 6144, 'disk' => 30720, 'cpu' => 0, 'image' => 'ghcr.io/smoke/java:17']);
ServerVariable::query()->create(['server_id' => $owned->id, 'variable_id' => $level->id, 'variable_value' => 'smoke world']);
// Like FTB's modpack ID (EU-B2): optional and empty by default, but without it the egg installs nothing.
$pack = $tested->variables()->create(['name' => 'Modpack ID', 'description' => 'Smoke', 'env_variable' => 'MODPACK_ID', 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => ['nullable', 'integer'], 'sort' => 3]);
ServerVariable::query()->create(['server_id' => $owned->id, 'variable_id' => $pack->id, 'variable_value' => '123']);
$export = json_decode(app(EggExporterService::class)->handle($tested->id, EggFormat::JSON), true);
$agent = array_replace(collect($export['variables'])->firstWhere('env_variable', 'LEVEL_NAME'), ['name' => 'User Agent', 'env_variable' => 'USER_AGENT', 'rules' => ['required'], 'user_viewable' => false, 'user_editable' => false, 'sort' => 2]);
// Like CurseForge (EU-B3): the new version lists an older Java first; the test server must keep the servers' image.
$remotes['smoke-tested'] = array_replace($export, ['name' => 'Smoke Tested 2', 'features' => ['eula'], 'variables' => [...$export['variables'], $agent], 'docker_images' => ['Java 8' => 'ghcr.io/smoke/java:8', 'Java 17' => 'ghcr.io/smoke/java:17']]);
// Like the real panel: every node is fully allocated on paper, without overallocation. A test server only runs a few
// minutes, so Test first must still find a node instead of saying that no node has room.
Node::query()->update(['memory' => 1024, 'disk' => 1024, 'cpu' => 100, 'memory_overallocate' => 0, 'disk_overallocate' => 0, 'cpu_overallocate' => 0]);
// Factory servers get random ports, some in the test range: only ports made after this point count.
$portsBefore = Allocation::query()->whereBetween('port', EggTester::PORTS)->pluck('id')->all();
$leftovers = function () use ($portsBefore) {
    $servers = Server::query()->where('external_id', 'like', EggTester::MARK.'%')->count();
    $ports = Allocation::query()->whereBetween('port', EggTester::PORTS)->whereNotIn('id', $portsBefore)->count();
    $copies = Egg::query()->where('name', 'like', '%(update test)')->count();

    return $servers + $ports + $copies + EggTest::query()->count();
};
// The same by kind, for the message of a check that failed.
$leftoverNames = fn (): string => (string) json_encode([
    'servers' => Server::query()->where('external_id', 'like', EggTester::MARK.'%')->pluck('name')->all(),
    'ports' => Allocation::query()->whereBetween('port', EggTester::PORTS)->whereNotIn('id', $portsBefore)->pluck('port')->all(),
    'copies' => Egg::query()->where('name', 'like', '%(update test)')->pluck('name')->all(),
    'tests' => EggTest::query()->pluck('egg_id')->all(),
]);
step('Test first on the page makes a test server on a test port from a copy', function () use ($admin, $tested, $node) {
    Settings::saveForm(['mode' => 'ask']);
    Runner::run(true);
    must(EggUpdate::query()->find($tested->id)?->found_hash !== null, 'the update was not found');
    Livewire::actingAs($admin)->test(EggUpdatesWidget::class)
        ->callAction(TestAction::make('test')->table($tested->fresh()))->assertHasNoErrors();
    $test = EggTest::query()->where('egg_id', $tested->id)->first();
    must($test?->stage === 'installing', 'not installing: '.($test?->stage ?? 'no test').' '.EggUpdate::query()->find($tested->id)?->test_reason);
    $server = Server::query()->find($test->server_id);
    must(EggTester::isTestServer($server) && (int) $server->node_id === (int) $node->id, 'no test server on the node');
    $port = Allocation::query()->find($test->allocation_id)?->port;
    must($port >= EggTester::PORTS[0] && $port <= EggTester::PORTS[1], 'port '.$port.' is outside the test range');
    // Nobody can join a test server: it listens on the node only (EULA, Jeroen 05-11).
    $ip = Allocation::query()->find($test->allocation_id)?->ip;
    must($ip === '127.0.0.1', 'the test server listens on '.$ip.', where players could join');
    must((int) $server->egg_id === (int) $test->copy_egg_id && (int) $test->copy_egg_id !== (int) $tested->id, 'the test server does not use a copy');
    must($tested->fresh()->name === 'Smoke Tested', 'the real egg changed before the test');
    $values = ServerVariable::query()->where('server_id', $server->id)->with('variable')->get()->mapWithKeys(fn (ServerVariable $value) => [$value->variable->env_variable => $value->variable_value]);
    must((int) $server->memory >= 6144 && (int) $server->disk >= 30720 && (int) $server->cpu === 0, 'the test server is smaller than the egg\'s server: '.$server->memory.' MB, '.$server->disk.' MB disk, '.$server->cpu.'% CPU');
    must($values['LEVEL_NAME'] === 'smoke world', 'the test server does not use the value the servers use: '.$values['LEVEL_NAME']);
    must($values['USER_AGENT'] === TestEnvironment::FILLER, 'the new User Agent has no value: '.$values['USER_AGENT']);
    must($server->image === 'ghcr.io/smoke/java:17', 'the test server does not use the image the servers use: '.$server->image);
    must(($values['MODPACK_ID'] ?? '') === '123', 'an empty default does not take the value the servers use: '.($values['MODPACK_ID'] ?? 'none'));
});
step('a passing test updates the egg, cleans up and tells the root admin', function () use ($admin, $tested, $leftovers, &$wings) {
    $test = EggTest::query()->where('egg_id', $tested->id)->firstOrFail();
    Server::query()->whereKey($test->server_id)->update(['status' => null]);
    EggTester::tick();
    must(EggTester::stage($tested) === 'starting', 'not starting after the install: '.EggTester::stage($tested));
    // Like Paper: the egg asks for the EULA. Only the temporary test server accepts it, before its first start.
    $eula = Http::recorded(fn ($request) => str_contains($request->url(), '/files/write') && str_contains(urldecode($request->url()), 'eula.txt') && trim($request->body()) === 'eula=true');
    must($eula->isNotEmpty(), 'the test server did not accept the EULA before it started');
    $wings = 'running';
    EggTester::tick();
    must($tested->fresh()->name === 'Smoke Tested 2', 'not updated after a passing test');
    must(EggUpdate::query()->find($tested->id)->test_ok === true, 'the passed test is not remembered');
    must($leftovers() === 0, 'left behind after the test: '.$leftovers());
    must(collect(bell($admin))->contains(fn ($title) => str_contains($title, 'Smoke Tested')), 'no notification about the test');
});
step('a failing test keeps the egg, says why and cleans up', function () use ($admin, $tested, $leftovers, &$remotes) {
    // In the mode Test first, the scheduled run itself starts the test of a used egg.
    $remotes['smoke-tested']['name'] = 'Smoke Tested 3';
    Settings::saveForm(['mode' => 'test']);
    Runner::run(true);
    $test = EggTest::query()->where('egg_id', $tested->id)->firstOrFail();
    Server::query()->whereKey($test->server_id)->update(['status' => ServerState::InstallFailed]);
    $before = count(bell($admin));
    EggTester::tick();
    must($tested->fresh()->name === 'Smoke Tested 2', 'updated after a failed test');
    $state = EggUpdate::query()->find($tested->id);
    must($state->test_ok === false && $state->test_reason !== null, 'the failure is not remembered');
    must($state->found_hash !== null, 'the update is no longer listed');
    must($leftovers() === 0, 'left behind after the failed test: '.$leftovers());
    must(count(bell($admin)) > $before, 'no notification about the failed test');
});
step('a failed install keeps the install log for Explain', function () use ($tested) {
    $log = EggUpdate::query()->find($tested->id)->test_log;
    must(is_array($log) && end($log) === 'Install failed', 'the install log of the failed test is not kept: '.json_encode($log));
});
step('a test server that stops keeps its console for Explain', function () use ($tested, $leftovers, &$wings) {
    EggTester::queue($tested->fresh());
    $test = EggTest::query()->where('egg_id', $tested->id)->firstOrFail();
    Server::query()->whereKey($test->server_id)->update(['status' => null]);
    $wings = 'starting';
    EggTester::tick();
    EggTest::query()->whereKey($test->id)->update(['stage_at' => now()->subMinute()]);
    $wings = 'offline';
    EggTester::tick();
    $state = EggUpdate::query()->find($tested->id);
    must($state->test_ok === false, 'the stopped test did not fail: '.$state->test_reason);
    must($state->test_log === ['[Server] Starting Smoke', 'Error: Unable to access jarfile server.jar'], 'the console is not kept: '.json_encode($state->test_log));
    must($leftovers() === 0, 'left behind after the stopped test: '.$leftovers());
});
step('Explain\'s button sits after "Last test failed" and gets the console, only for root admins', function () use ($admin, $tested) {
    $id = 'simplify-eggupdates:test:'.$tested->id;
    // Stands in for Explain: it renders its button on this hook, with the problem id as scope.
    FilamentView::registerRenderHook('simplify::problem.actions', fn (array $scopes = []) => '<i data-smoke-explain="'.e($scopes[1] ?? '').'"></i>');
    $html = Livewire::actingAs($admin)->test(EggUpdatesWidget::class)->assertHasNoErrors()->html();
    must(str_contains($html, 'data-smoke-explain="simplify-problem:'.$id.'"'), 'no Explain button after the failed test');
    $source = collect(app()->tagged('simplify.problems'))->first(fn ($source) => $source instanceof EggUpdatesProblems);
    must($source !== null, 'the problem source is not tagged simplify.problems');
    $other = User::factory()->create();
    must($source->canExplainProblem($id, $admin) && ! $source->canExplainProblem($id, $other), 'the problem source does not check the user');
    must(! $source->canExplainProblem('simplify-eggupdates:test:0', $admin) && ! $source->canExplainProblem('simplify:install:'.$tested->id, $admin), 'the problem source takes an id that is not its own');
    $problem = $source->explainProblem($id, $admin);
    must(($problem['lines'] ?? null) === ['[Server] Starting Smoke', 'Error: Unable to access jarfile server.jar'] && str_contains($problem['title'], 'Smoke Tested'), 'the problem source does not give the console: '.json_encode($problem));
    must($source->explainProblem($id, $other) === null, 'the console goes to a user who is not a root admin');
    $other->delete();
});
step('with Simplify the reason of a failed test and of a dead update link is a text in the egg\'s row, not a description, which Simplify\'s lists leave out (EU-B4)', function () use ($admin, $tested) {
    // From the setup step on, Simplify's Addon class is there in every run: the real one, or the stub.
    $html = eggsPageWithDeadLink($admin);
    must(inCells($html, 'Last test failed') === [1, 0], 'why the test failed is not in the row once, outside a description: '.json_encode(inCells($html, 'Last test failed')));
    must(inCells($html, '404 Not Found') === [1, 0], 'why the update link cannot be checked is not in the row once, outside a description: '.json_encode(inCells($html, '404 Not Found')));
    must(substr_count($html, 'data-smoke-explain="simplify-problem:simplify-eggupdates:test:'.$tested->id.'"') === 1, 'not one Explain button after the failed test');
});
step('a test server\'s page is locked: only Force kill and Retry, for root admins, and nobody can join it (EULA)', function () use ($admin, $tested, $leftovers, $leftoverNames) {
    EggTester::queue($tested->fresh());
    $test = EggTest::query()->where('egg_id', $tested->id)->firstOrFail();
    $server = Server::query()->findOrFail($test->server_id);
    must(Allocation::query()->find($test->allocation_id)?->ip === EggTester::IP, 'the test server can be joined from outside the node');
    if (class_exists('Simplify\Core\Addons\Addon')) {
        $locked = app(EggUpdatesAddon::class)->lockedServer($server);
        must(($locked['actions'] ?? null) === TestServerActions::class && str_contains($locked['notice'] ?? '', 'Smoke Tested'), 'the test server\'s page is not locked: '.json_encode($locked));
        $other = Server::query()->where('external_id', 'not like', EggTester::MARK.'%')->orWhereNull('external_id')->first();
        must($other === null || app(EggUpdatesAddon::class)->lockedServer($other) === null, 'a normal server\'s page is locked');
    }
    $stranger = User::factory()->create();
    Livewire::actingAs($stranger)->test(TestServerActions::class, ['server' => $server->uuid])->assertForbidden();
    // Pelican refuses to delete the user who is logged in.
    auth()->setUser($admin);
    $stranger->delete();
    // Retry: a fresh test server, the old one is gone.
    Livewire::actingAs($admin)->test(TestServerActions::class, ['server' => $server->uuid])->call('retry')->assertHasNoErrors()->assertRedirect();
    $retried = EggTest::query()->where('egg_id', $tested->id)->firstOrFail();
    must($retried->server_id !== null && (int) $retried->server_id !== (int) $server->id && Server::query()->find($server->id) === null, 'Retry did not start again on a fresh test server');
    must($leftovers() === 4, 'Retry left the old test behind: '.$leftoverNames());
    // Force kill: the test stops as failed, the egg keeps its version and nothing is left.
    $fresh = Server::query()->findOrFail($retried->server_id);
    Livewire::actingAs($admin)->test(TestServerActions::class, ['server' => $fresh->uuid])->call('kill')->assertHasNoErrors()->assertRedirect();
    must($tested->fresh()->name === 'Smoke Tested 2', 'Force kill updated the egg');
    $state = EggUpdate::query()->find($tested->id);
    must($state->test_ok === false && str_contains((string) $state->test_reason, __('simplify-eggupdates::egg-updates.tests.killed')), 'Force kill is not remembered as a stopped test: '.$state->test_reason);
    must($leftovers() === 0, 'left behind after Force kill: '.$leftovers());
});
step('the scheduler\'s minute during Test first starts no second test server (EU-B6)', function () use ($tested, $leftovers, $leftoverNames) {
    // Test first is still making the test server (the copy of the egg comes first) when the scheduler's minute comes
    // by, or a second click: the same queued test must not start twice, or only the last test server is cleaned up.
    $cameBy = false;
    Egg::created(function (Egg $copy) use (&$cameBy) {
        if (! $cameBy && str_ends_with((string) $copy->name, '(update test)')) {
            $cameBy = true;
            EggTester::tick();
        }
    });
    EggTester::queue($tested->fresh());
    must($cameBy, 'the second run did not come by while the test server was made');
    // One test, one copy and one test server that the test knows, so it is cleaned up afterwards.
    $test = EggTest::query()->where('egg_id', $tested->id)->first();
    $servers = Server::query()->where('external_id', 'like', EggTester::MARK.'%')->pluck('id')->all();
    $copies = Egg::query()->where('name', 'like', '%(update test)')->count();
    must($test?->stage === 'installing' && count($servers) === 1 && $copies === 1 && (int) $test->server_id === (int) $servers[0],
        'the queued test was started twice: '.$leftoverNames().' '.EggUpdate::query()->find($tested->id)?->test_reason);
    EggTester::kill(Server::query()->where('external_id', 'like', EggTester::MARK.'%')->firstOrFail());
    must($leftovers() === 0, 'left behind after the test: '.$leftoverNames());
});
step('Force kill says that the test is stopped and its test server deleted (EU-B7)', function () use ($tested, $leftovers) {
    EggTester::queue($tested->fresh());
    $message = EggTester::kill(Server::query()->where('external_id', 'like', EggTester::MARK.'%')->firstOrFail())?->message;
    must($message === 'The test of '.$tested->fresh()->name.' is stopped and its test server deleted.', 'Force kill says: '.$message);
    must($leftovers() === 0, 'left behind after Force kill: '.$leftovers());
});
// An egg like a Discord bot or a game with an admin password: its servers fill in a token and passwords that only
// their owner has. A test server never gets those (Jeroen 30-11): it runs with the default or a neutral value.
$secrets = ['BOT_TOKEN' => 'real-bot-token-0123456789', 'SERVER_PASSWORD' => 'real-join-password', 'RCON' => 'real-rcon-password'];
$needsOwnValue = 'This egg needs a value only you have (a token or password), so it cannot be tested first';
step('Test first never gives the test server a token or password of the egg\'s servers', function () use (&$remotes, $node, $secrets) {
    $bot = remoteEgg('Smoke Bot', $remotes, []);
    $server = Server::factory()->create(['egg_id' => $bot->id, 'node_id' => $node->id]);
    // The factory gives the server a random port, sometimes one in the test range, which would count as left behind.
    Allocation::query()->whereKey($server->allocation_id)->update(['port' => EggTester::PORTS[0] - 2]);
    // Required without a default, optional, one whose environment name says nothing, and one that is no secret.
    $variables = [
        ['BOT_TOKEN', 'Bot token', ['required', 'string']],
        ['SERVER_PASSWORD', 'Join password', ['nullable', 'string']],
        ['RCON', 'RCON password', ['required', 'string', 'max:32']],
        ['LEVEL_NAME', 'Level name', ['required', 'string']],
    ];
    foreach ($variables as $sort => [$env, $name, $rules]) {
        $variable = $bot->variables()->create(['name' => $name, 'description' => 'Smoke', 'env_variable' => $env, 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => $rules, 'sort' => $sort + 1]);
        ServerVariable::query()->create(['server_id' => $server->id, 'variable_id' => $variable->id, 'variable_value' => $secrets[$env] ?? 'bot world']);
    }
    $remotes['smoke-bot'] = array_replace(json_decode(app(EggExporterService::class)->handle($bot->id, EggFormat::JSON), true), ['name' => 'Smoke Bot 2']);
    // As on a real panel in the mode Test first: the scheduled run finds the update and starts the test.
    Settings::saveForm(['mode' => 'test']);
    Runner::run(true);
    $test = EggTest::query()->where('egg_id', $bot->id)->first();
    must($test?->stage === 'installing' && EggTest::query()->count() === 1, 'not one test server for the egg: '.($test?->stage ?? 'no test').' '.EggUpdate::query()->find($bot->id)?->test_reason);
    $values = ServerVariable::query()->where('server_id', $test->server_id)->with('variable')->get()->mapWithKeys(fn (ServerVariable $value) => [$value->variable->env_variable => (string) $value->variable_value])->all();
    must(array_intersect($values, $secrets) === [], 'the test server got a secret of a real server: '.implode(', ', array_keys(array_intersect($values, $secrets))));
    must($values['BOT_TOKEN'] !== '' && $values['RCON'] !== '' && $values['SERVER_PASSWORD'] === '', 'a required secret has no neutral value, or an optional one is filled: '.json_encode($values));
    must($values['LEVEL_NAME'] === 'bot world', 'a value that is no secret is no longer the one the servers use: '.$values['LEVEL_NAME']);
});
step('a test that fails without such a value says, after the reason, that the egg needs a value only its owner has', function () use ($admin, $tested, $leftovers, $needsOwnValue, &$wings) {
    $bot = Egg::query()->where('name', 'Smoke Bot')->firstOrFail();
    $test = EggTest::query()->where('egg_id', $bot->id)->firstOrFail();
    Server::query()->whereKey($test->server_id)->update(['status' => null]);
    $wings = 'starting';
    EggTester::tick();
    EggTest::query()->whereKey($test->id)->update(['stage_at' => now()->subMinute()]);
    $wings = 'offline';
    EggTester::tick();
    $state = EggUpdate::query()->find($bot->id);
    must($state->test_ok === false && $bot->fresh()->name === 'Smoke Bot', 'the stopped test did not fail, or the egg was updated: '.$state->test_reason);
    must($state->test_reason === 'the test server stopped while starting. '.$needsOwnValue, 'the reason is: '.$state->test_reason);
    must($leftovers() === 0, 'left behind after the failed test: '.$leftovers());
    $html = Livewire::actingAs($admin)->test(EggUpdatesWidget::class)->assertHasNoErrors()->html();
    must(str_contains($html, 'Last test failed: the test server stopped while starting. '.$needsOwnValue), 'the egg\'s row does not say it');
    $bodies = $admin->fresh()->notifications()->get()->map(fn ($notification) => (string) ($notification->data['body'] ?? ''));
    must($bodies->contains(fn (string $body) => str_contains($body, 'The test failed: the test server stopped while starting. '.$needsOwnValue.'. The current egg stays.')), 'the notification does not say it');
    // An egg without such a value keeps its plain reason.
    must(! str_contains((string) EggUpdate::query()->find($tested->id)?->test_reason, 'only you have'), 'an egg without a token or password says it too');
});
step('an egg with a password is still tested: with a neutral value its test passes and updates the egg', function () use ($leftovers, &$wings) {
    $bot = Egg::query()->where('name', 'Smoke Bot')->firstOrFail();
    EggTester::queue($bot);
    $test = EggTest::query()->where('egg_id', $bot->id)->firstOrFail();
    Server::query()->whereKey($test->server_id)->update(['status' => null]);
    $wings = 'starting';
    EggTester::tick();
    $wings = 'running';
    EggTester::tick();
    $state = EggUpdate::query()->find($bot->id);
    must($state?->test_ok === true && $bot->fresh()->name === 'Smoke Bot 2', 'the test did not pass: '.$state?->test_reason);
    must($leftovers() === 0, 'left behind after the test: '.$leftovers());
});
step('only root admins see the Updates block and its buttons', function () use ($admin) {
    $other = User::factory()->create();
    auth()->setUser($other);
    must(! EggUpdatesWidget::canView() && ! EggUpdates::canAccess(), 'a user who is not a root admin sees Egg Updates');
    auth()->setUser($admin);
    $other->delete();
});
step('No settings gear on Pelican\'s Plugins page: settings live on the Egg updates page (EU-B1)', function () {
    must(! is_subclass_of(SimplifyEggUpdatesPlugin::class, HasPluginSettings::class), 'the plugin still implements HasPluginSettings');
});
step('Copy log is gone again after 1.1.5 (B7)', function () use ($admin) {
    $html = Livewire::actingAs($admin)->test(ListEggs::class)->assertHasNoErrors()->html();
    must(str_contains($html, 'Check now') && ! str_contains($html, 'Copy log'), 'the Copy log button is still in the title bar');
    must(! view()->exists('simplify-eggupdates::debug-log'), 'the Copy log view is still there');
    must(! class_exists('Simplify\EggUpdates\Services\DebugLog'), 'the DebugLog class is still there');
});
// Test first on every public egg (pelican-eggs, cloned by CI into PUBLIC_EGGS): each one as the installed egg, used
// by a server without any own values, and a new version at its update URL. Test first must make the test server,
// start it and update the egg, and leave nothing behind. Eggs Pelican itself cannot import are listed, not failed.
$public = getenv('PUBLIC_EGGS') ?: '';
if ($public !== '' && is_dir($public)) {
    $published = [];
    Http::fake(['public-eggs.test/*' => function ($request) use (&$published) {
        return Http::response($published[basename((string) parse_url($request->url(), PHP_URL_PATH))] ?? '');
    }]);
    step('Test first works for every public egg', function () use ($public, &$published, &$wings, $node, $leftovers) {
        $files = collect(iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($public, FilesystemIterator::SKIP_DOTS))))
            ->keys()->filter(fn ($path) => ! preg_match('#/\.git(hub)?/#', $path) && preg_match('#/egg-[^/]+\.(json|ya?ml)$#', $path))->sort()->values();
        $failures = $unimportable = [];
        foreach ($files as $i => $path) {
            $name = substr($path, strlen($public) + 1);
            $format = Definition::format($path);
            try {
                $real = app(EggImporterService::class)->fromContent((string) file_get_contents($path), $format, new Egg);
            } catch (Throwable $e) {
                $unimportable[] = $name.': '.Definition::reason($e);

                continue;
            }
            $file = $i.'.'.($format === EggFormat::YAML ? 'yaml' : 'json');
            $real->forceFill(['update_url' => 'https://public-eggs.test/'.$file])->save();
            $definition = RemoteEgg::parse((string) file_get_contents($path), $format);
            $definition['name'] = $real->name.' 2';
            $published[$file] = $format === EggFormat::YAML ? Yaml::dump($definition, 8, 2) : json_encode($definition);
            $used = Server::factory()->create(['egg_id' => $real->id, 'node_id' => $node->id]);
            $before = $leftovers();
            $wings = 'starting';
            try {
                EggTester::queue($real->fresh());
                $test = EggTest::query()->where('egg_id', $real->id)->first();
                if ($test === null) {
                    throw new RuntimeException('not made: '.EggUpdate::query()->find($real->id)?->test_reason);
                }
                Server::query()->whereKey($test->server_id)->update(['status' => null]);
                EggTester::tick();
                $wings = 'running';
                EggTester::tick();
                $state = EggUpdate::query()->find($real->id);
                if ($state?->test_ok !== true || $real->fresh()->name !== $definition['name']) {
                    throw new RuntimeException('not passed: '.$state?->test_reason);
                }
            } catch (Throwable $e) {
                $failures[] = $name.': '.Definition::reason($e);
                EggTest::query()->where('egg_id', $real->id)->get()->each(function (EggTest $test) {
                    (new ReflectionMethod(EggTester::class, 'cleanUp'))->invoke(null, $test);
                    $test->delete();
                });
            }
            // Passed or failed, Test first itself must leave nothing behind.
            if ($leftovers() !== $before) {
                $failures[] = $name.': left behind: '.($leftovers() - $before);
            }
            app(ServerDeletionService::class)->withForce()->handle($used);
            // The factory gives the server a random port, sometimes one in the test range.
            Allocation::query()->whereKey($used->allocation_id)->delete();
            EggBackup::query()->where('egg_id', $real->id)->delete();
            EggUpdate::query()->whereKey($real->id)->delete();
            $real->variables()->delete();
            $real->delete();
        }
        echo '     '.$files->count().' public eggs, '.count($unimportable)." that Pelican cannot import:\n";
        foreach ($unimportable as $line) {
            echo "       $line\n";
        }
        foreach ($failures as $line) {
            echo "     FAILED $line\n";
        }
        must($files->count() > 500, 'too few public eggs: '.$files->count());
        must($failures === [], count($failures).' of '.$files->count().' public eggs fail Test first');
    });
}
// Last, because it makes Pelican's Eggs page by hand, outside Livewire, and Livewire's tests after it would see that page.
step('Egg Updates\' buttons sit in the egg\'s row of Pelican\'s table: Update, Test first and Put back, without Pelican\'s own Update (G5)', function () use ($admin, &$remotes) {
    $egg = remoteEgg('Smoke Gamma', $remotes, ['name' => 'Smoke Gamma 2']);
    Settings::saveForm(['mode' => 'ask']);
    Runner::run(true);
    EggsTable::reset();
    $actions = collect(eggsTable($admin)->getRecordActions());
    $names = $actions->map(fn ($action) => $action->getName());
    must($names->contains('egg_updates_update') && $names->contains('egg_updates_test') && $names->contains('egg_updates_put_back'), 'Egg Updates\' buttons are not in the row: '.$names->implode(', '));
    must($actions->filter(fn ($action) => EggsTable::isPelicansUpdate($action))->isEmpty(), 'Pelican\'s own Update button is still in the row');
    eggsTableAction($admin, 'egg_updates_update', $egg->fresh());
    must($egg->fresh()->name === 'Smoke Gamma 2', 'Update in the row did not update the egg');
    eggsTableAction($admin, 'egg_updates_put_back', $egg->fresh());
    must($egg->fresh()->name === 'Smoke Gamma', 'Put back in the row did not restore the egg');
    must(EggUpdate::query()->find($egg->id)->held === true, 'not held after Put back');
    // Ticked eggs (Jeroen 14-12): Update selected takes the place of Pelican's bulk Update, which keeps nothing, and
    // updates only the ticked eggs that have an update, each keeping its previous version.
    EggsTable::reset();
    $flat = function (array $actions) use (&$flat): array {
        return array_merge([], ...array_map(fn ($action) => method_exists($action, 'getActions') ? $flat($action->getActions()) : [$action], array_values($actions)));
    };
    $bulk = collect($flat(eggsTable($admin)->getToolbarActions()));
    must($bulk->contains(fn ($action) => $action->getName() === 'egg_updates_update_selected'), 'Update selected is not among the actions for ticked eggs: '.$bulk->map(fn ($action) => $action->getName())->implode(', '));
    must($bulk->filter(fn ($action) => EggsTable::isPelicansBulkUpdate($action))->isEmpty(), 'Pelican\'s own bulk Update (without keeping the previous version) is still there');
    $plain = Egg::factory()->create(['name' => 'Smoke Ticked Without Update']);
    must(UpdatesTable::updateChosen(collect([$plain])) === false, 'Update selected did something with only an egg without an update ticked');
    EggUpdate::for($egg->id)->fill(['held' => false])->save();
    Runner::run(true);
    must(UpdatesTable::updateChosen(collect([$egg->fresh(), $plain])), 'Update selected found no update among the ticked eggs');
    must($egg->fresh()->name === 'Smoke Gamma 2' && $plain->fresh()->name === 'Smoke Ticked Without Update', 'Update selected did not update just the ticked egg with an update');
    must(EggBackup::query()->where('egg_id', $egg->id)->exists(), 'Update selected kept no previous version');
    $plain->delete();
    // Other admins get Pelican's table as it is.
    $other = User::factory()->create();
    EggsTable::reset();
    $names = collect(eggsTable($other)->getRecordActions())->map(fn ($action) => $action->getName());
    must(! $names->contains('egg_updates_update') && ! EggsTable::extended(), 'Egg Updates went into the table for a user who is not a root admin');
    auth()->setUser($admin);
    $other->delete();
});
echo $failed ? "Some steps failed\n" : "All steps passed\n";
exit($failed ? 1 : 0);
