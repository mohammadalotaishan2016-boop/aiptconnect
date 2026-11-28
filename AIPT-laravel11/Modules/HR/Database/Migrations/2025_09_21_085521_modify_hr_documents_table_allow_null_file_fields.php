<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class ModifyHrDocumentsTableAllowNullFileFields extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Use raw SQL to modify the columns to allow NULL values
        DB::statement('ALTER TABLE hr_documents MODIFY COLUMN file_name VARCHAR(255) NULL');
        DB::statement('ALTER TABLE hr_documents MODIFY COLUMN file_path VARCHAR(255) NULL');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Use raw SQL to revert back to NOT NULL constraints
        DB::statement('ALTER TABLE hr_documents MODIFY COLUMN file_name VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE hr_documents MODIFY COLUMN file_path VARCHAR(255) NOT NULL');
    }
}