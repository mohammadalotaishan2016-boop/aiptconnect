<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateLiCaseAuditLogsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('li_case_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('case_id')->unsigned()->index();
            $table->foreign('case_id')->references('id')->on('li_cases')->onDelete('cascade')->onUpdate('cascade');
            
            $table->bigInteger('user_id')->unsigned()->index();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            
            $table->string('action'); // 'created', 'updated', 'deleted', 'status_changed', 'assigned', 'procedure_changed', etc.
            $table->string('field_name')->nullable(); // specific field that was changed
            $table->text('old_value')->nullable(); // previous value
            $table->text('new_value')->nullable(); // new value
            $table->text('description')->nullable(); // human-readable description
            $table->json('changes')->nullable(); // JSON of all changes made in this action
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
            
            // Indexes for better performance
            $table->index(['case_id', 'created_at']);
            $table->index(['action', 'created_at']);
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('li_case_audit_logs');
    }
}