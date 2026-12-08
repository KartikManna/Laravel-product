<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Manages versioned caching for paginated product list queries.
 *
 * Uses a version key instead of cache tags so invalidation works identically
 * across file, database, array, and Redis cache drivers.
 */
class ProductCacheService
{
    private const string VERSION_KEY = 'products:cache_version';

    /**
     * Retrieve a cached product list payload or compute and store it for 5 minutes.
     *
     * @param  array<string, mixed>  $filters
     * @param  Closure(): array{items: list<array<string, mixed>>, meta: array<string, mixed>}  $callback
     * @return array{items: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function rememberList(array $filters, Closure $callback): array
    {
        $key = $this->buildCacheKey($filters);
        $ttl = (int) config('services.api.product_cache_ttl_seconds', 300);

        /** @var array{items: list<array<string, mixed>>, meta: array<string, mixed>} */
        return Cache::remember($key, now()->addSeconds($ttl), $callback);
    }

    /**
     * Invalidate all cached product list queries by advancing the cache version.
     */
    public function invalidate(): void
    {
        $currentVersion = $this->currentVersion();

        Cache::forever(self::VERSION_KEY, $currentVersion + 1);
    }

    /**
     * Get the current cache version integer.
     */
    public function currentVersion(): int
    {
        $version = Cache::get(self::VERSION_KEY);

        if (is_int($version) && $version >= 1) {
            return $version;
        }

        Cache::forever(self::VERSION_KEY, 1);

        return 1;
    }

    /**
     * Build a deterministic cache key for the given query parameters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildCacheKey(array $filters): string
    {
        ksort($filters);
        $hash = hash('sha256', (string) json_encode($filters));

        return sprintf('products:list:v%d:%s', $this->currentVersion(), $hash);
    }
}
