<?php

namespace App\Repositories;

use App\Contracts\ProductRepositoryInterface;
use App\Models\Product;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Model;

class ProductRepository implements ProductRepositoryInterface
{
    public function paginate(int $limit = 10): CursorPaginator
    {
        return Product::query()
            ->orderBy('created_at', 'desc')
            ->cursorPaginate($limit);
    }

    public function findOrFail(string $id): Model
    {
        return Product::findOrFail($id);
    }

    public function findForUpdate(string $id): Model
    {
        return Product::lockForUpdate()->findOrFail($id);
    }

    public function create(array $data): Model
    {
        return Product::create($data);
    }

    public function update(string $id, array $data): Model
    {
        $product = $this->findOrFail($id);
        $product->update($data);

        return $product->fresh();
    }

    public function delete(string $id): Model
    {
        $product = $this->findOrFail($id);
        $product->delete();

        return $product;
    }

    public function lowStock(int $limit = 10): CursorPaginator
    {
        return Product::query()
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->orderBy('stock_quantity', 'asc')
            ->cursorPaginate($limit);
    }

    public function incrementStock(Model $product, int $quantity): void
    {
        $product->increment('stock_quantity', $quantity);
    }

    public function decrementStock(Model $product, int $quantity): void
    {
        $product->decrement('stock_quantity', $quantity);
    }
}
