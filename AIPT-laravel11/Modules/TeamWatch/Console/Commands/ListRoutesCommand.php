<?php

namespace Modules\TeamWatch\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

class ListRoutesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'teamwatch:routes {--filter= : Filter routes by name pattern}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List all TeamWatch module routes';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('🔍 Listing TeamWatch Module Routes...');
        $this->newLine();

        $filter = $this->option('filter');
        $routes = collect(Route::getRoutes());
        
        // Filter routes by TeamWatch prefix
        $teamwatchRoutes = $routes->filter(function ($route) use ($filter) {
            $name = $route->getName();
            $uri = $route->uri();
            
            // Check if it's a TeamWatch route
            $isTeamWatch = $name && str_starts_with($name, 'tmw.') || 
                           str_starts_with($uri, 'tmw/');
            
            // Apply additional filter if specified
            if ($filter && $isTeamWatch) {
                return str_contains($name, $filter) || str_contains($uri, $filter);
            }
            
            return $isTeamWatch;
        });

        if ($teamwatchRoutes->isEmpty()) {
            $this->warn('⚠️  No TeamWatch routes found!');
            $this->newLine();
            
            $this->info('🔍 Checking for potential issues:');
            
            // Check if any routes exist
            $totalRoutes = $routes->count();
            $this->line("Total routes in application: {$totalRoutes}");
            
            // Check for routes with 'tmw' in the name
            $tmwNamedRoutes = $routes->filter(function ($route) {
                $name = $route->getName();
                return $name && str_contains($name, 'tmw');
            });
            
            if ($tmwNamedRoutes->isNotEmpty()) {
                $this->info('Found routes with "tmw" in name:');
                foreach ($tmwNamedRoutes as $route) {
                    $this->line("  - {$route->getName()} -> {$route->uri()}");
                }
            } else {
                $this->warn('No routes with "tmw" in name found');
            }
            
            // Check for routes with 'tmw' in URI
            $tmwUriRoutes = $routes->filter(function ($route) {
                return str_contains($route->uri(), 'tmw');
            });
            
            if ($tmwUriRoutes->isNotEmpty()) {
                $this->info('Found routes with "tmw" in URI:');
                foreach ($tmwUriRoutes as $route) {
                    $this->line("  - {$route->getName()} -> {$route->uri()}");
                }
            } else {
                $this->warn('No routes with "tmw" in URI found');
            }
            
            $this->newLine();
            $this->info('🎯 Troubleshooting steps:');
            $this->line('1. Clear route cache: php artisan route:clear');
            $this->line('2. Clear config cache: php artisan config:clear');
            $this->line('3. Check if module is properly registered');
            $this->line('4. Verify RouteServiceProvider is loading routes');
            
            return 1;
        }

        $this->info("Found {$teamwatchRoutes->count()} TeamWatch routes:");
        $this->newLine();

        $headers = ['Name', 'URI', 'Methods', 'Controller'];
        $rows = [];

        foreach ($teamwatchRoutes as $route) {
            $name = $route->getName() ?? 'N/A';
            $uri = $route->uri();
            $methods = implode(', ', array_filter($route->methods(), fn($method) => $method !== 'HEAD'));
            
            $controller = 'N/A';
            if ($route->getController()) {
                $controller = get_class($route->getController()) . '@' . $route->getActionMethod();
            }
            
            $rows[] = [$name, $uri, $methods, $controller];
        }

        $this->table($headers, $rows);

        $this->newLine();
        $this->info('🔗 Test URLs:');
        $this->line('• Test route: /tmw/test');
        $this->line('• Routes list: /tmw/routes');
        $this->line('• Database diagnostic: /tmw/diagnostic');

        return 0;
    }
}
