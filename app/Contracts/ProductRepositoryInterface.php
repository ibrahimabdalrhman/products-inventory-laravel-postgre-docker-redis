<?php

namespace App\Contracts;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Model;

interface ProductRepositoryInterface
{
    public function paginate(int $limit = 10): CursorPaginator;

    public function findOrFail(string $id): Model;

    public function findForUpdate(string $id): Model;

    public function create(array $data): Model;

    public function update(string $id, array $data): Model;

    public function delete(string $id): Model;

    public function lowStock(int $limit = 10): CursorPaginator;

    public function incrementStock(Model $product, int $quantity): void;

    public function decrementStock(Model $product, int $quantity): void;
}
