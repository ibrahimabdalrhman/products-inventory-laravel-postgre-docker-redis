<?php

namespace App\Services;

use App\Contracts\CacheServiceInterface;
use App\Contracts\ProductRepositoryInterface;
use App\Enums\CacheKey;
use App\Events\LowStockDetected;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $repository,
        private readonly CacheServiceInterface $cache
    ) {}

    # Get all products (cached)
    public function getAll(int $limit = 10)
    {
        return $this->cache->remember(
            CacheKey::PRODUCT_LIST,
            "limit_{$limit}",
            fn () => $this->repository->paginate($limit)
        );
    }

    # Create a new product and invalidate list caches
    public function create(array $data)
    {
        $product = $this->repository->create($data);

        $this->invalidateProductCaches();

        return $product;
    }

    # Show a single product (cached)
    public function show(string $id)
    {
        return $this->cache->remember(
            CacheKey::PRODUCT_DETAIL,
            $id,
            fn () => $this->repository->findOrFail($id)
        );
    }

    # Update a product and invalidate its cache
    public function update(string $id, array $data)
    {
        $product = $this->repository->update($id, $data);

        $this->cache->forget(CacheKey::PRODUCT_DETAIL, $id);
        $this->invalidateProductCaches();

        return $product;
    }

    # Delete a product (soft delete) and invalidate its cache
    public function delete(string $id)
    {
        $product = $this->repository->delete($id);

        $this->cache->forget(CacheKey::PRODUCT_DETAIL, $id);
        $this->invalidateProductCaches();

        return $product;
    }

    # Adjust stock with an atomic Redis lock to prevent race conditions
    public function adjustStock(string $productId, string $type, int $quantity)
    {
        return $this->cache->lock(
            name: "stock_lock:{$productId}",
            seconds: 10,
            waitSeconds: 5,
            callback: function () use ($productId, $type, $quantity) {
                return DB::transaction(function () use ($productId, $type, $quantity) {

                    # Re-fetch inside lock + transaction for accurate stock reading
                    $product = $this->repository->findForUpdate($productId);

                    if ($type === 'increment') {
                        $this->repository->incrementStock($product, $quantity);
                    }

                    if ($type === 'decrement') {
                        if ($product->stock_quantity < $quantity) {
                            abort(422, 'Not enough stock available');
                        }
                        $this->repository->decrementStock($product, $quantity);
                    }

                    $product = $product->fresh();

                    # Invalidate cache after stock change
                    $this->cache->forget(CacheKey::PRODUCT_DETAIL, $product->id);
                    $this->invalidateProductCaches();

                    # Dispatch low stock alert event if threshold breached
                    if ($product->stock_quantity <= $product->low_stock_threshold) {
                        event(new LowStockDetected($product));
                    }

                    return $product;
                });
            }
        );
    }

    # Get low-stock products (cached with short TTL)
    public function getLowStock(int $limit = 10)
    {
        return $this->cache->remember(
            CacheKey::LOW_STOCK_LIST,
            "limit_{$limit}",
            fn () => $this->repository->lowStock($limit)
        );
    }

    # Invalidate all product-related list caches
    private function invalidateProductCaches(): void
    {
        $this->cache->forgetByTag('products');
    }
}
