<?php

// Every language has exactly the English keys of every file, each key once, and keeps every :placeholder of the
// English text.
declare(strict_types=1);

function flat(array $lines, string $prefix = ''): array
{
    $out = [];
    foreach ($lines as $key => $value) {
        if (is_array($value)) {
            $out += flat($value, $prefix.$key.'.');
        } else {
            $out[$prefix.$key] = $value;
        }
    }

    return $out;
}

/**
 * Keys that stand twice in one array of a language file. PHP keeps the last one without a word, so the first text is
 * never shown (EU-B7: Force kill said "the test server stopped while starting").
 *
 * @return list<string>
 */
function twice(string $path): array
{
    $tokens = token_get_all((string) file_get_contents($path));
    $arrays = [];
    $found = [];
    foreach ($tokens as $i => $token) {
        if ($token === '[') {
            $arrays[] = [];
        } elseif ($token === ']') {
            array_pop($arrays);
        } elseif (is_array($token) && $token[0] === T_CONSTANT_ENCAPSED_STRING && $arrays !== []) {
            $next = $i + 1;
            while (is_array($tokens[$next] ?? null) && $tokens[$next][0] === T_WHITESPACE) {
                $next++;
            }
            if (is_array($tokens[$next] ?? null) && $tokens[$next][0] === T_DOUBLE_ARROW) {
                $last = count($arrays) - 1;
                if (isset($arrays[$last][$token[1]])) {
                    $found[] = $token[1].' (line '.$token[2].')';
                }
                $arrays[$last][$token[1]] = true;
            }
        }
    }

    return $found;
}

$root = __DIR__.'/../lang';
$failures = [];
$files = array_map('basename', glob($root.'/en/*.php'));
$locales = array_map('basename', glob($root.'/*', GLOB_ONLYDIR));
foreach ($locales as $locale) {
    foreach ($files as $file) {
        $path = "$root/$locale/$file";
        if (! is_file($path)) {
            $failures[] = "$locale: $file is missing";

            continue;
        }
        foreach (twice($path) as $key) {
            $failures[] = "$locale/$file: $key stands twice, so the first text is never shown";
        }
        $en = flat(require "$root/en/$file");
        $lines = flat(require $path);
        foreach (array_diff_key($en, $lines) as $key => $_) {
            $failures[] = "$locale/$file: missing $key";
        }
        foreach (array_diff_key($lines, $en) as $key => $_) {
            $failures[] = "$locale/$file: unknown key $key";
        }
        foreach (array_intersect_key($lines, $en) as $key => $text) {
            preg_match_all('/:[a-z_]+/', $en[$key], $want);
            preg_match_all('/:[a-z_]+/', (string) $text, $have);
            $lost = array_diff($want[0], $have[0]);
            if ($lost) {
                $failures[] = "$locale/$file: $key lost ".implode(', ', $lost);
            }
        }
    }
}
if ($failures) {
    echo "FAIL translations:\n  ".implode("\n  ", $failures)."\n";
    exit(1);
}
echo 'PASS '.count($locales).' languages have every key once and every placeholder'."\n";
