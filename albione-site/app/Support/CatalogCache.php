<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cache for the public catalogue pages.
 *
 * Every key contains a version number, so an edit in the admin panel makes all
 * cached pages stale at once without touching sessions or login rate limits.
 */
class CatalogCache
{
    private const VERSION_KEY = 'catalog.version';

    public static function remember(string $key, int $minutes, Closure $callback): mixed
    {
        $version = Cache::rememberForever(self::VERSION_KEY, fn () => 1);

        return Cache::remember("catalog:{$version}:{$key}", now()->addMinutes($minutes), $callback);
    }

    public static function invalidate(): void
    {
        Cache::forever(self::VERSION_KEY, (int) Cache::get(self::VERSION_KEY, 1) + 1);
    }
}
