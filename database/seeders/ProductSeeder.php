<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        for ($i = 1; $i <= 20; $i++) {

            Product::create([
                'id' => Str::uuid(),

                'sku' => 'SKU-' . strtoupper(Str::random(6)),

                'name' => 'Product ' . $i,

                'description' => 'This is description for product ' . $i,

                'price' => rand(100, 1000),

                'stock_quantity' => rand(0, 200),

                'low_stock_threshold' => 10,

                'status' => collect(['active', 'inactive', 'discontinued'])->random(),
            ]);
        }
    }
}