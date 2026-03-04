<?php

namespace App\Contracts;

use App\Enums\CacheKey;
use Closure;

interface CacheServiceInterface
{
    
    # Get a value from cache, or execute the callback and store the result.
     
    public function remember(CacheKey $cacheKey, string|int|null $identifier, Closure $callback): mixed;

    
    # Store a value in cache.
     
    public function put(CacheKey $cacheKey, string|int|null $identifier, mixed $value): bool;

    
    # Get a value from cache.
     
    public function get(CacheKey $cacheKey, string|int|null $identifier = null): mixed;

    
    # Remove a specific key from cache.
     
    public function forget(CacheKey $cacheKey, string|int|null $identifier = null): bool;

    
    # Flush all cache entries for a given tag.
     
    public function forgetByTag(string $tag): bool;

    
    # Execute a callback within an atomic lock.
     
    public function lock(string $name, int $seconds, int $waitSeconds, Closure $callback): mixed;
}
