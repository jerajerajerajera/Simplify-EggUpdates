<?php

// The connections between Simplify's plugins (docs/koppelingen.md) and Explain's button after every error. The same
// file in the core and every add-on (tests/docs-sync.sh in the add-ons keeps it equal to the core's main branch).
//
// 1. Every connection this repo offers or uses (tags, events, render hooks, browser events, Addon methods, Customize
//    keys, classes of the core or of another add-on) has a row in docs/koppelingen.md with this repo as provider or
//    user. A new connection without a row fails, so whoever adds it also writes down who has to follow.
// 2. Every error message can get Explain's button: a red bell notification carries an error id, an error line in a
//    view (role="alert", or a <p> or <div> with the class is-danger) has the spot simplify::problem.actions, an error toast in a script asks for an id. Red
//    Filament messages get the button from Explain itself. A message that cannot have one says why with
//    "explain: none (reason)" on its line.
declare(strict_types=1);

$root = dirname(__DIR__);
$plugin = json_decode((string) file_get_contents($root.'/plugin.json'), true);
$id = (string) ($plugin['id'] ?? '');
$namespace = (string) ($plugin['namespace'] ?? '');
$failures = [];

/** @return array<string, string> path => contents of the plugin's own files (no tests, docs or examples) */
function koppelingenFiles(string $root): array
{
    $files = [];
    foreach (['src', 'resources'] as $dir) {
        if (! is_dir($root.'/'.$dir)) {
            continue;
        }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$dir, FilesystemIterator::SKIP_DOTS)) as $file) {
            if (preg_match('/\.(php|js|css)$/', (string) $file)) {
                $files[substr((string) $file, strlen($root) + 1)] = (string) file_get_contents((string) $file);
            }
        }
    }
    ksort($files);

    return $files;
}

// The rows of docs/koppelingen.md: | KP-n | kind | `name` | provider | users | who follows |
$rows = [];
foreach (explode("\n", (string) @file_get_contents($root.'/docs/koppelingen.md')) as $line) {
    $cells = array_map('trim', explode('|', trim($line, " |\t")));
    if (count($cells) >= 6 && preg_match('/^KP-\d+$/', $cells[0]) && preg_match('/^`([^`]+)`$/', $cells[2], $name)) {
        preg_match_all('/simplify(?:-[a-z]+)?/', $cells[3].' '.$cells[4], $repos);
        $rows[$cells[1].' '.$name[1]] = array_unique($repos[0]);
    }
}
if ($rows === []) {
    $failures[] = 'docs/koppelingen.md has no rows';
}

$files = koppelingenFiles($root);
$found = [];
$add = function (string $kind, string $name, string $file) use (&$found): void {
    $found[$kind.' '.$name] ??= $file;
};
$own = str_replace('\\', '\\\\{1,2}', preg_quote($namespace, '/'));
foreach ($files as $file => $code) {
    foreach ([
        'tag' => ['/->tag\(\s*\[[^\]]*\]\s*,\s*\'([a-z][a-z0-9.:_-]*)\'/', '/const TAG = \'([a-z][a-z0-9.:_-]*)\'/'],
        'event' => ['/Event::(?:listen|hasListeners|dispatch)\(\s*\'(simplify[a-z0-9.:_-]*)\'/', '/\bevent\(\s*\'(simplify[a-z0-9.:_-]*)\'/', '/const EVENT = \'(simplify[a-z0-9.:_-]*)\'/'],
        'hook' => ['/renderHook\(\s*\'(simplify::[a-z0-9._-]+)\'/', '/registerRenderHook\(\s*\'(simplify::[a-z0-9._-]+)\'/'],
    ] as $kind => $patterns) {
        foreach ($patterns as $pattern) {
            preg_match_all($pattern, $code, $m);
            foreach ($m[1] as $name) {
                $add($kind, $name, $file);
            }
        }
    }
    // Browser events between plugins (the core's own events between its scripts stay internal).
    if ($id !== 'simplify') {
        preg_match_all('/(?:CustomEvent|\$dispatch|addEventListener|dispatchEvent)\(\s*[\'"](simplify:[a-z-]+)/', $code, $m);
        foreach ($m[1] as $name) {
            $add('browser-event', $name, $file);
        }
    }
    // Classes of the core (in an add-on) and of another add-on (anywhere).
    preg_match_all('/Simplify\\\\{1,2}(Core|Toolkit|ServerMaker|EggUpdates|Explain|Hosting|Themes)\\\\{1,2}([A-Za-z\\\\]*[A-Za-z])/', $code, $m, PREG_SET_ORDER);
    foreach ($m as [$whole, $package, $class]) {
        $class = 'Simplify\\'.$package.'\\'.preg_replace('/\\\\+/', '\\', $class);
        if (! str_starts_with($class.'\\', $namespace.'\\')) {
            $add($package === 'Core' ? 'kernklasse' : 'add-on-klasse', $class, $file);
        }
    }
    // Addon methods: the contract in the core, the ones an add-on fills in.
    if ($file === 'src/Addons/Addon.php' || preg_match('/\bextends Addon\b/', $code)) {
        preg_match_all('/public function (\w+)\(/', $code, $m);
        foreach ($m[1] as $name) {
            $add('addon', $name, $file);
        }
    }
    // Customize keys: the core's defaults, and the ones an add-on sets in overviewDefaults().
    if (preg_match('/const OVERVIEW_DEFAULTS = \{([^}]*)\}/', $code, $m)) {
        preg_match_all('/(\w+):/', $m[1], $keys);
        foreach ($keys[1] as $name) {
            $add('customize', $name, $file);
        }
    }
    if (preg_match('/function overviewDefaults\([^)]*\)[^{]*\{(.*?)\n    \}/s', $code, $m)) {
        preg_match_all('/\'(\w+)\' =>/', $m[1], $keys);
        foreach ($keys[1] as $name) {
            $add('customize', $name, $file);
        }
    }
}
foreach ($found as $key => $file) {
    if (! isset($rows[$key])) {
        $failures[] = "new connection $key ($file): add a row to docs/koppelingen.md (in the core first) and say who has to follow";
    } elseif (! in_array($id, $rows[$key], true)) {
        $failures[] = "$id uses $key ($file) but is not in its row of docs/koppelingen.md: add it as provider or user";
    }
}

// 2. Explain's button after every error.
foreach ($files as $file => $code) {
    $lines = explode("\n", $code);
    foreach ($lines as $i => $line) {
        $near = implode("\n", array_slice($lines, max(0, $i - 12), 15));
        if (str_contains($line, 'explain: none') || str_contains($near, 'explain: none')) {
            continue;
        }
        if (str_contains($line, 'sendToDatabase(') && preg_match('/danger/', $near) && ! preg_match('/simplify_problem|notificationAction/', $near)) {
            $failures[] = "$file:".($i + 1).': a red bell notification without an error id (simplify_problem)';
        }
        if (str_ends_with($file, '.blade.php') && preg_match('/role="alert"|<(p|div)\\b[^>]*class="[^"]*\\bis-danger\\b/', $line)
            && ! str_contains(implode("\n", array_slice($lines, $i, 25)), 'simplify::problem.actions')) {
            $failures[] = "$file:".($i + 1).': an error line without the spot simplify::problem.actions';
        }
        if (str_ends_with($file, '.js') && preg_match('/\btoast\([^;]*\'(danger|warn)\'/', $line) && ! preg_match('/failed\(|withProblem\(/', $line)) {
            $failures[] = "$file:".($i + 1).': an error toast without Explain: use failed(key) or toastResult(result)';
        }
    }
}

if ($failures) {
    echo "FAIL koppelingen:\n  ".implode("\n  ", $failures)."\n";
    exit(1);
}
echo 'PASS koppelingen: '.count($found)." connections in docs/koppelingen.md, every error can get Explain's button\n";
