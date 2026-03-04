<?php

namespace App\Providers;

use App\Contracts\CacheServiceInterface;
use App\Contracts\ProductRepositoryInterface;
use App\Repositories\ProductRepository;
use App\Services\Cache\CacheService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CacheServiceInterface::class, CacheService::class);
        $this->app->bind(ProductRepositoryInterface::class, ProductRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
