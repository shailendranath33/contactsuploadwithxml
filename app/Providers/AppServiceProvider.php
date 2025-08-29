<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\ContactImporter;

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
        $this->app->singleton(ContactImporter::class, function ($app) {
        return new ContactImporter();
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
