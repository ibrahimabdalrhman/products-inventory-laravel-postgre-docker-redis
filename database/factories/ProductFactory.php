<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'id'                  => Str::uuid()->toString(),
            'sku'                 => 'SKU-' . strtoupper(Str::random(8)),
            'name'                => fake()->words(3, true),
            'description'         => fake()->sentence(),
            'price'               => fake()->randomFloat(2, 1, 999),
            'stock_quantity'      => fake()->numberBetween(0, 500),
            'low_stock_threshold' => 10,
            'status'              => 'active',
        ];
    }

    # Product with low stock (below threshold)
    public function lowStock(): static
    {
        return $this->state(fn () => [
            'stock_quantity'      => fake()->numberBetween(0, 5),
            'low_stock_threshold' => 10,
        ]);
    }

    # Product with no stock
    public function outOfStock(): static
    {
        return $this->state(fn () => [
            'stock_quantity' => 0,
        ]);
    }

    # Discontinued product
    public function discontinued(): static
    {
        return $this->state(fn () => [
            'status' => 'discontinued',
        ]);
    }
}
