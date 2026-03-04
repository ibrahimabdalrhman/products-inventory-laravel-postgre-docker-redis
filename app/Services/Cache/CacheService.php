<?php

namespace App\Services\Cache;

use App\Contracts\CacheServiceInterface; 
use App\Enums\CacheKey;                  
use Closure;                             
use Illuminate\Support\Facades\Cache;    
use Illuminate\Support\Facades\Log;      

class CacheService implements CacheServiceInterface
{
    # Get from cache or execute callback and store result (cache-aside pattern)
    public function remember(CacheKey $cacheKey, string|int|null $identifier, Closure $callback): mixed
    {
        $key = $cacheKey->key($identifier);
        $ttl = $cacheKey->ttl();

        return Cache::tags([$cacheKey->tag()])
            ->remember($key, $ttl, $callback);
    }

    # Store value in cache with predefined TTL and tag
    public function put(CacheKey $cacheKey, string|int|null $identifier, mixed $value): bool
    {
        $key = $cacheKey->key($identifier);
        $ttl = $cacheKey->ttl();

        return Cache::tags([$cacheKey->tag()])
            ->put($key, $value, $ttl);
    }

    # Retrieve value from cache by key and tag
    public function get(CacheKey $cacheKey, string|int|null $identifier = null): mixed
    {
        $key = $cacheKey->key($identifier);

        return Cache::tags([$cacheKey->tag()])->get($key);
    }

    # Remove specific cache key and log invalidation
    public function forget(CacheKey $cacheKey, string|int|null $identifier = null): bool
    {
        $key = $cacheKey->key($identifier);

        Log::debug("Cache invalidated: {$key}");

        return Cache::tags([$cacheKey->tag()])->forget($key);
    }

    # Flush all cache entries under a specific tag
    public function forgetByTag(string $tag): bool
    {
        Log::debug("Cache tag flushed: {$tag}");

        return Cache::tags([$tag])->flush();
    }

    # Execute callback within atomic Redis lock to prevent race conditions
    public function lock(string $name, int $seconds, int $waitSeconds, Closure $callback): mixed
    {
        return Cache::lock($name, $seconds)
            ->block($waitSeconds, $callback);
    }
}