<?php

namespace App\Enums;


 # Centralized cache key definitions.

enum CacheKey: string
{
    case PRODUCT_LIST     = 'products:list';
    case PRODUCT_DsETAIL   = 'products:detail:{id}';
    case LOW_STOCK_LIST   = 'products:low_stock';

    
     # Build the actual cache key, replacing {id} placeholder.
     
    public function key(string|int|null $identifier = null): string
    {
        $key = $this->value;

        if ($identifier !== null) {
            $key = str_replace('{id}', (string) $identifier, $key);
        }

        return $key;
    }

    # Get the TTL (in seconds) for each cache key.
    public function ttl(): int
    {
        return match ($this) {
            self::PRODUCT_LIST   => 300,   // 5 minutes
            self::PRODUCT_DETAIL => 600,   // 10 minutes
            self::LOW_STOCK_LIST => 120,   // 2 minutes (changes often)
        };
    }

    # Get the cache tag for group invalidation.
    public function tag(): string
    {
        return match ($this) {
            self::PRODUCT_LIST,
            self::PRODUCT_DETAIL,
            self::LOW_STOCK_LIST => 'products',
        };
    }
}
