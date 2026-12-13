<?php

namespace App\Providers;

use App\Services\CartService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Model::preventLazyLoading(! app()->isProduction());

        // Badge keranjang: tepat satu query SUM per halaman untuk user login, nol untuk guest.
        View::composer('layouts.shop', function ($view) {
            $count = auth()->check()
                ? app(CartService::class)->itemCount(auth()->id())
                : 0;

            $view->with('cartItemCount', $count);
        });
    }
}
