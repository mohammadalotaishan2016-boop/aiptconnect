<?php

namespace Modules\Secretary\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;

class SecretaryBladeServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerBladeDirectives();
    }

    /**
     * Register custom Blade directives for Secretary module
     */
    protected function registerBladeDirectives()
    {
        // Secretary permission directive
        Blade::directive('secretarycan', function ($permission) {
            return "<?php if(auth()->check() && auth()->user()->can({$permission})): ?>";
        });

        Blade::directive('endsecretarycan', function () {
            return "<?php endif; ?>";
        });

        // Secretary role directive
        Blade::directive('secretaryrole', function ($role) {
            return "<?php if(auth()->check() && auth()->user()->hasRole({$role})): ?>";
        });

        Blade::directive('endsecretaryrole', function () {
            return "<?php endif; ?>";
        });

        // Secretary admin directive
        Blade::directive('secretaryadmin', function () {
            return "<?php if(auth()->check() && (auth()->user()->hasRole('Secretary Admin') || auth()->user()->hasRole('SuperAdmin') || auth()->user()->can('secretary-admin-all'))): ?>";
        });

        Blade::directive('endsecretaryadmin', function () {
            return "<?php endif; ?>";
        });

        // Secretary manager directive
        Blade::directive('secretarymanager', function () {
            return "<?php if(auth()->check() && (auth()->user()->hasRole('Secretary Manager') || auth()->user()->hasRole('Secretary Admin') || auth()->user()->hasRole('SuperAdmin'))): ?>";
        });

        Blade::directive('endsecretarymanager', function () {
            return "<?php endif; ?>";
        });
    }
}
