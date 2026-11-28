<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Pagination\Paginator;
use App\Support\IdentityMasker;

//use Illuminate\Foundation\Application;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $helpers = app_path('Support/helpers.php');
        if (file_exists($helpers)) {
            require_once $helpers;
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Set memory limit for the application
        ini_set('memory_limit', '2048M');
        ini_set('max_execution_time', 600);
        
        Paginator::useBootstrap();

        View::composer(['trademarks::*', 'clients.*', 'applicants.*', 'associates.*'], function ($view) {
            foreach (IdentityMasker::mask($view->getData()) as $key => $value) {
                $view->with($key, $value);
            }
        });
         
        $this->registerTelescope();

        if ($this->app->isLocal()) {
            $this->registerTelescope();
        }
    }

    protected function registerTelescope()
{
    if (class_exists('Telescope')) {
        Telescope::ignoreMigrations();
        Telescope::filter(function () {
            return $this->app->environment('local');
        });
    }
}
}
