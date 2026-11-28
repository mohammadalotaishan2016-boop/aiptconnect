<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class OptimizePerformance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:optimize-performance';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Optimize Laravel application performance';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Starting Laravel Performance Optimization...');

        // Clear all caches
        $this->info('🗑️  Clearing caches...');
        Artisan::call('cache:clear');
        Artisan::call('config:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');

        // Optimize for production
        $this->info('⚡ Optimizing for production...');
        Artisan::call('config:cache');
        Artisan::call('route:cache');
        Artisan::call('view:cache');

        // Optimize autoloader
        $this->info('📦 Optimizing autoloader...');
        exec('composer install --optimize-autoloader --no-dev');

        // Clear compiled classes
        $this->info('🧹 Clearing compiled classes...');
        Artisan::call('clear-compiled');

        // Optimize database queries
        $this->info('🗄️  Optimizing database...');
        $this->optimizeDatabase();

        $this->info('✅ Performance optimization completed!');
        $this->info('💡 Dashboard should now load much faster!');
    }

    private function optimizeDatabase()
    {
        try {
            // Analyze tables for better query performance
            $tables = ['trade_mark_tickets', 'trademark_ticket_histories', 'users', 'countries', 'procedures'];
            
            foreach ($tables as $table) {
                DB::statement("ANALYZE TABLE {$table}");
                $this->line("  ✓ Analyzed table: {$table}");
            }

            // Show table sizes
            $this->info('📊 Table sizes:');
            foreach ($tables as $table) {
                $size = DB::select("SELECT 
                    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Size_MB'
                    FROM information_schema.tables 
                    WHERE table_schema = DATABASE() 
                    AND table_name = ?", [$table]);
                
                if (!empty($size)) {
                    $this->line("  - {$table}: {$size[0]->Size_MB} MB");
                }
            }

        } catch (\Exception $e) {
            $this->warn("⚠️  Database optimization failed: " . $e->getMessage());
        }
    }
}
