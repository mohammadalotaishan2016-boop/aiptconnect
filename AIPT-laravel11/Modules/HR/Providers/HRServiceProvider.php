<?php

namespace Modules\HR\Providers;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Pagination\Paginator;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\HR\Http\Middleware\EnsureHrRole;

class HRServiceProvider extends ServiceProvider
{
    /**
     * Module namespace
     */
    protected $moduleNamespace = 'Modules\HR\Http\Controllers';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../Config/config.php', 'hr'
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app['router']->aliasMiddleware('hr.role', EnsureHrRole::class);

        // Run after auth and before route-model binding, so a missing employee is 403
        // rather than a 404 from a parameter that never resolves.
        $this->app->make(Kernel::class)->addToMiddlewarePriorityBefore(
            SubstituteBindings::class,
            EnsureHrRole::class
        );

        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'hr');
        $this->loadTranslationsFrom(__DIR__ . '/../Resources/lang', 'hr');
        
        // Load routes with proper middleware and namespace
        Route::middleware('web')
            ->namespace($this->moduleNamespace)
            ->group(__DIR__ . '/../Routes/web.php');
            
        Route::prefix('api')
            ->middleware('api')
            ->namespace($this->moduleNamespace)
            ->group(__DIR__ . '/../Routes/api.php');

        // Set pagination default
        Paginator::defaultView('hr::pagination.bootstrap-5');
        Paginator::defaultSimpleView('hr::pagination.simple-bootstrap-5');

        // Publish assets
        $this->publishes([
            __DIR__ . '/../Resources/assets' => public_path('modules/hr'),
        ], 'hr-assets');

        // Publish config
        $this->publishes([
            __DIR__ . '/../Config/config.php' => config_path('hr.php'),
        ], 'hr-config');
    }
}

