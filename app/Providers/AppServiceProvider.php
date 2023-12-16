<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema; //Import Schema
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Route;
use Illuminate\Support\Facades\Request;
use App\Cake_category;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191); //Solved by increasing StringLength
        View::composer('layouts.app', function ($view) {
            $topCategories = Cake_category::doesnthave('category')
                ->orderBy('sorting_order', 'ASC')
                ->where('status', 'active')->take(9)->get();
            $view->with(compact('topCategories'));
        });
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }
}
