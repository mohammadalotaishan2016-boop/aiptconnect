<?php

namespace Modules\TaskOps\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\TaskOps\Http\Middleware\EnsureTaskOpsAssistantAccess;
use Modules\TaskOps\Support\TaskOpsNotificationTypes;

class TaskOpsServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'TaskOps';

    protected string $moduleNameLower = 'taskops';

    public function boot(): void
    {
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/Migrations'));
        $this->registerMorphMap();
        $this->registerLayoutComposer();
        $this->registerMiddleware();
    }

    protected function registerMiddleware(): void
    {
        $this->app->make(Router::class)->aliasMiddleware('taskops.assistant', EnsureTaskOpsAssistantAccess::class);
    }

    protected function registerLayoutComposer(): void
    {
        View::composer('taskops::layouts.master', function ($view): void {
            $count = 0;
            if (auth()->check()) {
                $count = (int) auth()->user()
                    ->unreadNotifications()
                    ->whereIn('type', TaskOpsNotificationTypes::databaseTypes())
                    ->count();
            }
            $view->with('taskopsUnreadNotificationCount', $count);
        });
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
        $this->registerCommands();
    }

    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Modules\TaskOps\Console\Commands\RunRecurringTaskSeries::class,
                \Modules\TaskOps\Console\Commands\SendWeeklyResponsibilityEvaluationReminders::class,
            ]);
        }
    }

    protected function registerConfig(): void
    {
        $this->mergeConfigFrom(
            module_path($this->moduleName, 'Config/config.php'),
            $this->moduleNameLower
        );
    }

    public function registerViews(): void
    {
        $sourcePath = module_path($this->moduleName, 'Resources/views');
        $this->loadViewsFrom($sourcePath, $this->moduleNameLower);
    }

    /**
     * Merge TaskOps subject aliases into the morph map.
     * Do not use enforceMorphMap() — it breaks app-wide morphs (e.g. notifications notifiable_type App\Models\User).
     */
    protected function registerMorphMap(): void
    {
        Relation::morphMap([
            'trademark_ticket' => \App\Models\TradeMarkTicket::class,
            'patent_ticket' => \Modules\Patent\Entities\PatentTicket::class,
            'secretary_ticket' => \Modules\Secretary\Entities\SecretaryTicket::class,
            'litigation_case' => \Modules\Litigation\Entities\LiCases::class,
        ], true);
    }
}
