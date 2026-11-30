<?php

declare(strict_types=1);

namespace Simplify\EggUpdates\Services;

use App\Enums\EggFormat;
use App\Models\Egg;
use App\Services\Eggs\Sharing\EggExporterService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Simplify\EggUpdates\Models\EggTest;
use Simplify\EggUpdates\Models\EggUpdate;
use Symfony\Component\Yaml\Yaml;

/**
 * Compares every egg with its update URL. Pelican does the same once a day but remembers the result for an hour;
 * this keeps it, so the list and the notifications stay until the egg is updated.
 */
final class UpdateChecker
{
    private const CHECKED_AT = 'simplify-eggupdates.checked-at';

    /**
     * Checks every egg with an update URL. A remote definition installed by Egg Updates before counts as current,
     * so an egg that Pelican rewrites on import (an older format) is not offered again and again.
     *
     * @return list<Egg> eggs with an update that was not known before
     */
    public static function check(): array
    {
        $new = [];
        // Copies made for a test of an update are not eggs of their own.
        $copies = EggTest::query()->whereNotNull('copy_egg_id')->select('copy_egg_id');
        foreach (Egg::query()->whereNotNull('update_url')->whereNotIn('id', $copies)->get() as $egg) {
            $state = EggUpdate::for($egg->id);
            try {
                $remote = RemoteEgg::fetch($egg);
                $differs = self::localHash($egg, $remote->format) !== $remote->hash;
            } catch (\Throwable $e) {
                // An update URL that cannot be read keeps what was known, and is listed once it keeps failing.
                $state->fill([
                    'link_failures' => $state->link_failures + 1,
                    'link_failed_at' => $state->link_failed_at ?? now(),
                    'link_error' => self::linkError($e),
                ])->save();

                continue;
            }
            if ($state->link_failures > 0) {
                $state->fill(['link_failures' => 0, 'link_failed_at' => null, 'link_error' => null])->save();
            }
            if (! $differs || $state->applied_hash === $remote->hash) {
                if ($state->exists && $state->found_hash !== null) {
                    $state->update(['found_hash' => null, 'found_at' => null, 'held' => false]);
                }
            } elseif ($state->found_hash !== $remote->hash) {
                $state->fill(['found_hash' => $remote->hash, 'found_at' => now(), 'held' => false])->save();
                $new[] = $egg;
            }
            // Pelican's own Update button on its Eggs page follows the same result.
            Cache::put('eggs.'.$egg->uuid.'.update', $state->found_hash !== null, now()->addHours(7));
        }
        Cache::forever(self::CHECKED_AT, now()->getTimestamp());

        return $new;
    }

    public static function checkedAt(): ?Carbon
    {
        $at = self::timestamp(Cache::get(self::CHECKED_AT));

        return $at === null ? null : Carbon::createFromTimestamp($at);
    }

    /**
     * The time of the last check as the cache gives it back, or null when it is not a time. Redis (the usual cache on
     * a panel that came from Pterodactyl) gives a number back as a string.
     */
    public static function timestamp(mixed $value): ?int
    {
        if (! is_int($value) && ! (is_string($value) && ctype_digit($value) && strlen($value) <= 12)) {
            return null;
        }

        return (int) $value > 0 ? (int) $value : null;
    }

    /** Why an update URL failed: its HTTP status ("404 Not Found"), "network" or "invalid". */
    private static function linkError(\Throwable $e): string
    {
        if ($e instanceof RequestException) {
            return trim($e->response->status().' '.$e->response->reason());
        }

        return $e instanceof ConnectionException ? 'network' : 'invalid';
    }

    private static function localHash(Egg $egg, EggFormat $format): string
    {
        $export = app(EggExporterService::class)->handle($egg->id, $format);
        $parsed = $format === EggFormat::YAML ? Yaml::parse($export) : json_decode($export, true);

        return Definition::hash(is_array($parsed) ? $parsed : []);
    }
}
