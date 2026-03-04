<?php

namespace App\Services;

use App\Contracts\CacheServiceInterface;
use App\Enums\CacheKey;
use App\Jobs\SendLowStockAlertJob;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function __construct(
        private readonly CacheServiceInterface $cache
    ) {}

    /**
     * Get all products (cached).
     */
    public function getAll(int $limit = 10)
    {
        return $this->cache->remember(
            CacheKey::PRODUCT_LIST,
            "limit_{$limit}",
            fn () => Product::query()
                ->orderBy('created_at', 'desc')
                ->cursorPaginate($limit)
        );
    }

    /**
     * Create a new product and invalidate list caches.
     */
    public function create(array $data)
    {
        $product = Product::create($data);

        $this->invalidateProductCaches();

        return $product;
    }

    /**
     * Show a single product (cached).
     */
    public function show(string $id)
    {
        return $this->cache->remember(
            CacheKey::PRODUCT_DETAIL,
            $id,
            fn () => Product::findOrFail($id)
        );
    }

    /**
     * Update a product and invalidate its cache.
     */
    public function update(string $id, array $data)
    {
        $product = Product::findOrFail($id);
        $product->update($data);

        $this->cache->forget(CacheKey::PRODUCT_DETAIL, $id);
        $this->invalidateProductCaches();

        return $product->fresh();
    }

    /**
     * Delete a product and invalidate its cache.
     */
    public function delete(string $id)
    {
        $product = Product::findOrFail($id);
        $product->delete();

        $this->cache->forget(CacheKey::PRODUCT_DETAIL, $id);
        $this->invalidateProductCaches();

        return $product;
    }

    /**
     * Adjust stock with an atomic lock to prevent race conditions.
     *
     * Uses Redis lock to ensure only one stock adjustment per product
     * can happen at a time, preventing over-selling.
     */
    public function adjustStock(Product $product, string $type, int $quantity)
    {
        return $this->cache->lock(
            name: "stock_lock:{$product->id}",
            seconds: 10,
            waitSeconds: 5,
            callback: function () use ($product, $type, $quantity) {
                return DB::transaction(function () use ($product, $type, $quantity) {

                    // Re-fetch inside lock + transaction for accurate stock reading
                    $product = Product::lockForUpdate()->findOrFail($product->id);

                    if ($type === 'increment') {
                        $product->increment('stock_quantity', $quantity);
                    }

                    if ($type === 'decrement') {
                        if ($product->stock_quantity < $quantity) {
                            abort(422, 'Not enough stock available');
                        }
                        $product->decrement('stock_quantity', $quantity);
                    }

                    $product = $product->fresh();

                    // Invalidate cache after stock change
                    $this->cache->forget(CacheKey::PRODUCT_DETAIL, $product->id);
                    $this->invalidateProductCaches();

                   

                    return $product;
                });
            }
        );
    }

    /**
     * Get low-stock products (cached with short TTL).
     */
    public function getLowStock(int $limit = 10)
    {
        return $this->cache->remember(
            CacheKey::LOW_STOCK_LIST,
            "limit_{$limit}",
            fn () => Product::query()
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                ->orderBy('stock_quantity', 'asc')
                ->cursorPaginate($limit)
        );
    }

    /**
     * Invalidate all product-related list caches.
     */
    private function invalidateProductCaches(): void
    {
        $this->cache->forgetByTag('products');
    }
}
