<?php

namespace Modules\TeamWatch\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;

class SetupDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'teamwatch:setup-db {--force : Force setup even if tables exist}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Set up TeamWatch module database tables and initial data';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('🚀 Setting up TeamWatch Module Database...');
        $this->newLine();

        try {
            // Check database connection
            DB::connection()->getPdo();
            $this->info('✅ Database connection successful');
        } catch (\Exception $e) {
            $this->error('❌ Database connection failed: ' . $e->getMessage());
            return 1;
        }

        // Check if tables already exist
        $draftsTableExists = Schema::hasTable('tmw_drafts');
        $historiesTableExists = Schema::hasTable('tmw_drafts_histories');

        if ($draftsTableExists && $historiesTableExists && !$this->option('force')) {
            $this->warn('⚠️  TeamWatch tables already exist. Use --force to recreate them.');
            return 0;
        }

        if ($this->option('force')) {
            $this->warn('🔄 Force option enabled - will recreate existing tables');
            
            if ($draftsTableExists) {
                Schema::dropIfExists('tmw_drafts');
                $this->info('🗑️  Dropped existing tmw_drafts table');
            }
            
            if ($historiesTableExists) {
                Schema::dropIfExists('tmw_drafts_histories');
                $this->info('🗑️  Dropped existing tmw_drafts_histories table');
            }
        }

        // Run migrations
        $this->info('🔄 Running TeamWatch migrations...');
        
        try {
            $migrationPath = 'Modules/TeamWatch/Database/Migrations';
            $exitCode = Artisan::call('migrate', [
                '--path' => $migrationPath,
                '--force' => true
            ]);
            
            if ($exitCode === 0) {
                $this->info('✅ Migrations completed successfully');
            } else {
                $this->error('❌ Migrations failed');
                return 1;
            }
        } catch (\Exception $e) {
            $this->error('❌ Error running migrations: ' . $e->getMessage());
            return 1;
        }

        // Verify tables were created
        $this->newLine();
        $this->info('🔍 Verifying table creation...');
        
        $draftsTableExists = Schema::hasTable('tmw_drafts');
        $historiesTableExists = Schema::hasTable('tmw_drafts_histories');
        
        if ($draftsTableExists) {
            $this->info('✅ tmw_drafts table created successfully');
            
            // Show table structure
            $columns = Schema::getColumnListing('tmw_drafts');
            $this->info('📋 Table columns: ' . implode(', ', $columns));
        } else {
            $this->error('❌ tmw_drafts table was not created');
        }
        
        if ($historiesTableExists) {
            $this->info('✅ tmw_drafts_histories table created successfully');
            
            // Show table structure
            $columns = Schema::getColumnListing('tmw_drafts_histories');
            $this->info('📋 Table columns: ' . implode(', ', $columns));
        } else {
            $this->error('❌ tmw_drafts_histories table was not created');
        }

        // Check for required related tables
        $this->newLine();
        $this->info('🔗 Checking required related tables...');
        
        $requiredTables = [
            'trade_mark_tickets' => 'Trademark tickets (required for foreign key)',
            'countries' => 'Countries (required for foreign key)',
            'users' => 'Users (required for foreign key)',
            'clients' => 'Clients (optional)',
            'applicants' => 'Applicants (optional)'
        ];

        $missingTables = [];
        
        foreach ($requiredTables as $table => $description) {
            $exists = Schema::hasTable($table);
            if ($exists) {
                $this->info("✅ {$description} table exists");
            } else {
                $this->warn("⚠️  {$description} table does not exist");
                if (in_array($table, ['trade_mark_tickets', 'countries', 'users'])) {
                    $missingTables[] = $table;
                }
            }
        }

        if (!empty($missingTables)) {
            $this->newLine();
            $this->warn('⚠️  Some required tables are missing:');
            foreach ($missingTables as $table) {
                $this->line("   - {$table}");
            }
            $this->warn('These tables are required for TeamWatch to function properly.');
        }

        // Create sample data if requested
        if ($this->confirm('Would you like to create sample draft data for testing?')) {
            $this->createSampleData();
        }

        $this->newLine();
        $this->info('🎉 TeamWatch database setup completed!');
        
        if (!empty($missingTables)) {
            $this->warn('⚠️  Please ensure all required tables exist before using the module.');
        }
        
        $this->info('You can now access the TeamWatch module at: /tmw');

        return 0;
    }

    /**
     * Create sample data for testing
     */
    private function createSampleData()
    {
        $this->info('📝 Creating sample data...');
        
        try {
            // Check if we have the required tables
            if (!Schema::hasTable('tmw_drafts')) {
                $this->warn('⚠️  Cannot create sample data - tmw_drafts table does not exist');
                return;
            }

            // Check if we have any existing data
            $existingCount = DB::table('tmw_drafts')->count();
            if ($existingCount > 0) {
                $this->warn('⚠️  Sample data already exists in tmw_drafts table');
                return;
            }

            // Create sample draft
            $draftId = DB::table('tmw_drafts')->insertGetId([
                'status' => 'created',
                'class' => 9, // Software class
                'Applicant' => 'Sample Applicant Inc.',
                'added_by' => 1, // Assuming user ID 1 exists
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $this->info("✅ Created sample draft with ID: {$draftId}");
            
            // Create sample history record
            if (Schema::hasTable('tmw_drafts_histories')) {
                DB::table('tmw_drafts_histories')->insert([
                    'draft_id' => $draftId,
                    'action' => 'created',
                    'comment' => 'Sample draft created during setup',
                    'user_id' => 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                
                $this->info('✅ Created sample history record');
            }
            
        } catch (\Exception $e) {
            $this->warn('⚠️  Error creating sample data: ' . $e->getMessage());
        }
    }
}
