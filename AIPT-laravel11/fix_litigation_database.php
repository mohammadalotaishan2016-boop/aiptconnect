<?php
/**
 * Database Fix Script for Litigation Module
 * Run this script to fix missing tables and columns in your local database
 */

require_once 'vendor/autoload.php';

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Starting Litigation Database Fix...\n";

try {
    // 1. Create li_case_audit_logs table if it doesn't exist
    if (!Schema::hasTable('li_case_audit_logs')) {
        echo "Creating li_case_audit_logs table...\n";
        Schema::create('li_case_audit_logs', function ($table) {
            $table->id();
            $table->bigInteger('case_id')->unsigned()->index();
            $table->foreign('case_id')->references('id')->on('li_cases')->onDelete('cascade')->onUpdate('cascade');
            
            $table->bigInteger('user_id')->unsigned()->index();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            
            $table->string('action');
            $table->string('field_name')->nullable();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->text('description')->nullable();
            $table->json('changes')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
            
            $table->index(['case_id', 'created_at']);
            $table->index(['action', 'created_at']);
            $table->index('user_id');
        });
        echo "✓ li_case_audit_logs table created\n";
    } else {
        echo "✓ li_case_audit_logs table already exists\n";
    }

    // 2. Add missing columns to li_cases table
    if (!Schema::hasColumn('li_cases', 'procedure_id')) {
        echo "Adding procedure_id column to li_cases...\n";
        Schema::table('li_cases', function ($table) {
            $table->bigInteger('procedure_id')->unsigned()->index()->nullable()->after('description');
            $table->foreign('procedure_id')->references('id')->on('li_procedures')->onDelete('cascade')->onUpdate('cascade');
        });
        echo "✓ procedure_id column added\n";
    } else {
        echo "✓ procedure_id column already exists\n";
    }

    if (!Schema::hasColumn('li_cases', 'next_procedure_date')) {
        echo "Adding next_procedure_date column to li_cases...\n";
        Schema::table('li_cases', function ($table) {
            $table->dateTime('next_procedure_date')->nullable()->after('procedure_id');
        });
        echo "✓ next_procedure_date column added\n";
    } else {
        echo "✓ next_procedure_date column already exists\n";
    }

    // 3. Fix table name case sensitivity for procedures
    if (Schema::hasTable('Li_procedures') && !Schema::hasTable('li_procedures')) {
        echo "Renaming Li_procedures to li_procedures...\n";
        DB::statement('RENAME TABLE `Li_procedures` TO `li_procedures`');
        echo "✓ Table renamed successfully\n";
    } else {
        echo "✓ li_procedures table name is correct\n";
    }

    // 4. Create li_procedures table if it doesn't exist
    if (!Schema::hasTable('li_procedures')) {
        echo "Creating li_procedures table...\n";
        Schema::create('li_procedures', function ($table) {
            $table->id();
            $table->string('procedure_name');
            $table->bigInteger('added_by')->unsigned()->index()->nullable();
            $table->foreign('added_by')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->timestamps();
        });
        
        // Insert sample data
        DB::table('li_procedures')->insert([
            'procedure_name' => 'Initial Filing',
            'added_by' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);
        echo "✓ li_procedures table created with sample data\n";
    } else {
        echo "✓ li_procedures table already exists\n";
    }

    echo "\n✅ Database fix completed successfully!\n";
    echo "You can now run your litigation module without errors.\n";

} catch (Exception $e) {
    echo "\n❌ Error occurred: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}
