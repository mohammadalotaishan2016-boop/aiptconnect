<?php

namespace Modules\Tasks\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Tasks\Http\Middleware\EnsureWorkspaceMember;
use Modules\Tasks\Notifications\Channels\BeamsChannel;
use Modules\Tasks\Services\TaskSyncService;

class TasksServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Tasks';

    protected string $moduleNameLower = 'tasks';

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);

        $this->app->singleton(TaskSyncService::class, function ($app) {
            $service = new TaskSyncService();
            foreach ((array) config('tasks.sync_targets', []) as $alias => $cfg) {
                if (! empty($cfg['syncer']) && class_exists($cfg['syncer'])) {
                    $service->register($alias, $app->make($cfg['syncer']));
                }
            }
            return $service;
        });

        $this->app->singleton(BeamsChannel::class, function ($app) {
            return new BeamsChannel($app->make(\App\Services\PusherBeamsService::class));
        });
    }

    public function boot(): void
    {
        $this->mergeConfigFrom(
            module_path($this->moduleName, 'Config/config.php'),
            $this->moduleNameLower
        );

        $this->loadViewsFrom(module_path($this->moduleName, 'Resources/views'), $this->moduleNameLower);
        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/Migrations'));
        $this->loadTranslationsFrom(module_path($this->moduleName, 'Resources/lang'), $this->moduleNameLower);

        $this->registerMorphMap();
        $this->registerMiddleware();
        $this->registerLayoutComposer();
        $this->registerCommands();
    }

    protected function registerMorphMap(): void
    {
        Relation::morphMap([
            'tasks_task' => \Modules\Tasks\Entities\Task::class,
            'tasks_workspace' => \Modules\Tasks\Entities\Workspace::class,
        ], true);
    }

    protected function registerMiddleware(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('tasks.workspace', EnsureWorkspaceMember::class);
    }

    protected function registerLayoutComposer(): void
    {
        View::composer('tasks::layouts.app', function ($view): void {
            $unread = 0;
            $workspaces = collect();
            if (auth()->check()) {
                $unread = (int) auth()->user()
                    ->unreadNotifications()
                    ->where('type', 'like', 'Modules\\Tasks\\Notifications\\%')
                    ->count();
                $userId = (int) auth()->id();
                $workspaces = \Modules\Tasks\Entities\Workspace::query()
                    ->select(['id', 'name', 'slug', 'color', 'icon'])
                    ->whereNull('archived_at')
                    ->where(function ($q) use ($userId) {
                        $q->where('owner_id', $userId)
                          ->orWhereExists(function ($qq) use ($userId) {
                              $qq->select(\DB::raw(1))
                                 ->from('tasks_workspace_members')
                                 ->whereColumn('tasks_workspace_members.workspace_id', 'tasks_workspaces.id')
                                 ->where('tasks_workspace_members.user_id', $userId);
                          });
                    })
                    ->orderBy('name')
                    ->limit(50)
                    ->get();
            }
            $view->with([
                'tasksUnreadNotificationCount' => $unread,
                'tasksSidebarWorkspaces' => $workspaces,
            ]);
        });
    }

    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Modules\Tasks\Console\Commands\NotifyDueSoonTasks::class,
            ]);
        }
    }
}
