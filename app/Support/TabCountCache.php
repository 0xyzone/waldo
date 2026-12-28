<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class TabCountCache
{
    private const VERSION_KEY = 'waldo:tab_counts:version';

    private const TTL_SECONDS = 90;

    /**
     * Request-level memoized payloads.
     *
     * @var array<string, mixed>
     */
    private static array $memo = [];

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function remember(string $bucket, callable $callback, int $ttl = self::TTL_SECONDS): mixed
    {
        if (array_key_exists($bucket, self::$memo)) {
            return self::$memo[$bucket];
        }

        $version = self::currentVersion();
        $cacheKey = "waldo:tab_counts:v{$version}:{$bucket}";

        return self::$memo[$bucket] = Cache::remember($cacheKey, $ttl, $callback);
    }

    public static function flush(): void
    {
        self::$memo = [];

        try {
            $next = self::currentVersion() + 1;
            Cache::forever(self::VERSION_KEY, $next);
        } catch (\Throwable) {
            Cache::forget(self::VERSION_KEY);
        }
    }

    private static function currentVersion(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
