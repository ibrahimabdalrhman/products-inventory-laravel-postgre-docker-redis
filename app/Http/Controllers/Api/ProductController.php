<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdjustStockRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use App\Services\ProductService;
use App\Traits\ApiHelperTrait;
use App\Transformers\PaginationCollection;
use App\Transformers\ProductResource;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use ApiHelperTrait;
    private ProductService $productService;


    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }


    /**
     * Display a listing of the resource.
     */

    public function index()
    {
        $products = $this->productService->getAll();

        return $this->returnAllDataJson(
            ProductResource::collection($products->items()),
            new PaginationCollection($products)
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request)
    {
        $product = $this->productService->create($request->validated());
        return $this->returnJson(new ProductResource($product));
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $product = $this->productService->show($id);
        return $this->returnJson(new ProductResource($product));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, string $id)
    {
        $updatedProduct = $this->productService->update($id, $request->validated());
        return $this->returnJson(new ProductResource($updatedProduct));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $product = $this->productService->delete($id);
        return $this->returnJson(new ProductResource($product));
    }

    public function adjustStock(AdjustStockRequest $request, string $id)
    {
        $product = Product::findOrFail($id);

        $updatedProduct = $this->productService->adjustStock(
            $product,
            $request->type,
            $request->quantity
        );

        return $this->returnJson(
            new ProductResource($updatedProduct),
            'Stock updated successfully'
        );
    }

    public function lowStock(Request $request)
    {
        $products = $this->productService->getLowStock(
            $request->limit ?? 10
        );

        return $this->returnAllDataJson(
            ProductResource::collection($products->items()),
            new PaginationCollection($products)
        );
    }
}
