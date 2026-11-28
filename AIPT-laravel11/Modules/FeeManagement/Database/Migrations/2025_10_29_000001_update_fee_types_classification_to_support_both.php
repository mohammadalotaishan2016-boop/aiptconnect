<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class UpdateFeeTypesClassificationToSupportBoth extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // For MySQL/MariaDB, we need to alter the enum to include 'both'
        DB::statement("ALTER TABLE fee_types MODIFY COLUMN classification ENUM('official', 'attorney', 'both') DEFAULT 'official'");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Revert back to original enum (Warning: this will fail if any records have 'both')
        DB::statement("ALTER TABLE fee_types MODIFY COLUMN classification ENUM('official', 'attorney') DEFAULT 'official'");
    }
}






