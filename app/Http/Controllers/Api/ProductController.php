<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdjustStockRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Services\ProductService;
use App\Traits\ApiHelperTrait;
use App\Transformers\PaginationCollection;
use App\Transformers\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use ApiHelperTrait;

    public function __construct(
        private readonly ProductService $productService
    ) {}

    # List all products with cursor pagination
    public function index(): JsonResponse
    {
        $products = $this->productService->getAll();

        return $this->returnAllDataJson(
            ProductResource::collection($products->items()),
            new PaginationCollection($products)
        );
    }

    # Create a new product
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->create($request->validated());

        return $this->returnJson(
            new ProductResource($product),
            'Product created successfully',
            true,
            201
        );
    }

    # Get a single product by ID
    public function show(string $id): JsonResponse
    {
        $product = $this->productService->show($id);

        return $this->returnJson(new ProductResource($product));
    }

    # Update a product
    public function update(UpdateProductRequest $request, string $id): JsonResponse
    {
        $updatedProduct = $this->productService->update($id, $request->validated());

        return $this->returnJson(new ProductResource($updatedProduct));
    }

    # Soft delete a product
    public function destroy(string $id): JsonResponse
    {
        $this->productService->delete($id);

        return $this->returnSuccess('Product deleted successfully');
    }

    # Adjust stock (increment/decrement)
    public function adjustStock(AdjustStockRequest $request, string $id): JsonResponse
    {
        $updatedProduct = $this->productService->adjustStock(
            $id,
            $request->type,
            $request->quantity
        );

        return $this->returnJson(
            new ProductResource($updatedProduct),
            'Stock updated successfully'
        );
    }

    # List products below their low stock threshold
    public function lowStock(Request $request): JsonResponse
    {
        $products = $this->productService->getLowStock(
            $request->integer('limit', 10)
        );

        return $this->returnAllDataJson(
            ProductResource::collection($products->items()),
            new PaginationCollection($products)
        );
    }
}
