<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('hr_compensations', function (Blueprint $table) {
            // Add missing columns that the controller expects
            $table->string('compensation_type')->after('type');
            $table->string('reason')->nullable()->after('compensation_type');
            $table->text('justification')->nullable()->after('reason');
            $table->boolean('taxable')->default(false)->after('is_taxable');
            $table->string('benefits_impact')->nullable()->after('taxable');
            $table->unsignedBigInteger('created_by')->nullable()->after('approved_by');
            $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
            
            // Add foreign key constraints
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('hr_compensations', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropColumn([
                'compensation_type', 'reason', 'justification', 
                'taxable', 'benefits_impact', 'created_by', 'updated_by'
            ]);
        });
    }
};
