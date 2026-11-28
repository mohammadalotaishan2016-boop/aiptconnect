<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        \Modules\TaskOps\Entities\WorkItem::class => \Modules\TaskOps\Policies\WorkItemPolicy::class,
        \Modules\TaskOps\Entities\TaskTemplate::class => \Modules\TaskOps\Policies\TaskTemplatePolicy::class,
        \Modules\Tasks\Entities\TaskTemplate::class => \Modules\Tasks\Policies\TaskTemplatePolicy::class,
        \Modules\POA\Entities\POADocument::class => \Modules\POA\Policies\POADocumentPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // users.role_id is what the role screen edits. Spatie checks model_has_roles,
        // which is missing or stale for some accounts, so a granted role permission
        // never reaches @can or the permission middleware.
        Gate::before(function ($user, $ability) {
            if (! is_string($ability) || ! method_exists($user, 'legacyRolePermissionNames')) {
                return null;
            }

            return in_array($ability, $user->legacyRolePermissionNames(), true) ? true : null;
        });
    }
}
