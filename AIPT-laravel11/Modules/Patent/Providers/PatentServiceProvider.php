<?php

namespace Modules\Patent\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Database\Eloquent\Factory;
use Modules\Patent\Services\PatentNotificationReadService;

class PatentServiceProvider extends ServiceProvider
{
    /**
     * @var string $moduleName
     */
    protected $moduleName = 'Patent';

    /**
     * @var string $moduleNameLower
     */
    protected $moduleNameLower = 'patent';

    /**
     * Boot the application events.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->registerCommands();
        $this->registerViewComposers();
        // Load migrations based on environment
        if (app()->environment('testing') || env('APP_ENV') === 'testing') {
            $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/TestMigrations'));
        } else {
            $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/Migrations'));
        }
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->register(RouteServiceProvider::class);
    }

    /**
     * Register config.
     *
     * @return void
     */
    protected function registerConfig()
    {
        $this->publishes([
            module_path($this->moduleName, 'Config/config.php') => config_path($this->moduleNameLower . '.php'),
        ], 'config');
        $this->mergeConfigFrom(
            module_path($this->moduleName, 'Config/config.php'), $this->moduleNameLower
        );
    }

    /**
     * Register views.
     *
     * @return void
     */
    public function registerViews()
    {
        $viewPath = resource_path('views/modules/' . $this->moduleNameLower);

        $sourcePath = module_path($this->moduleName, 'Resources/views');

        $this->publishes([
            $sourcePath => $viewPath
        ], ['views', $this->moduleNameLower . '-module-views']);

        $this->loadViewsFrom(array_merge($this->getPublishableViewPaths(), [$sourcePath]), $this->moduleNameLower);
    }

    /**
     * Register translations.
     *
     * @return void
     */
    public function registerTranslations()
    {
        $langPath = resource_path('lang/modules/' . $this->moduleNameLower);

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $this->moduleNameLower);
        } else {
            $this->loadTranslationsFrom(module_path($this->moduleName, 'Resources/lang'), $this->moduleNameLower);
        }
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array
     */
    public function provides()
    {
        return [];
    }

    private function getPublishableViewPaths(): array
    {
        $paths = [];
        foreach (\Config::get('view.paths') as $path) {
            if (is_dir($path . '/modules/' . $this->moduleNameLower)) {
                $paths[] = $path . '/modules/' . $this->moduleNameLower;
            }
        }
        return $paths;
    }

    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Modules\Patent\Console\Commands\SendPatentDeadlineReminders::class,
                \Modules\Patent\Console\Commands\UpdateOverdueAnnualFees::class,
                \Modules\Patent\Console\Commands\SendAnnualFeeReminders::class,
            ]);
        }
    }

    protected function registerViewComposers(): void
    {
        View::composer('patent::layouts.partials.notification-bell', function ($view) {
            if (! auth()->check()) {
                $view->with([
                    'navUnreadCount' => 0,
                    'recentNotifications' => collect(),
                ]);
                return;
            }

            $service = app(PatentNotificationReadService::class);
            $view->with([
                'navUnreadCount' => $service->getUnreadCount(auth()->id()),
                'recentNotifications' => $service->getRecentUnread(auth()->id(), 5),
            ]);
        });
    }
}
