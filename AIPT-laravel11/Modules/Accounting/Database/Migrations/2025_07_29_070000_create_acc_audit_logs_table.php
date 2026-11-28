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
        Schema::create('acc_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action'); // create, update, delete, view, export, etc.
            $table->string('module'); // invoices, clients, payments, etc.
            $table->string('entity_type')->nullable(); // Invoice, Client, Payment, etc.
            $table->unsignedBigInteger('entity_id')->nullable(); // ID of the affected record
            $table->text('description'); // Human readable description
            $table->json('old_values')->nullable(); // Previous values (for updates)
            $table->json('new_values')->nullable(); // New values (for updates/creates)
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('url')->nullable();
            $table->string('method')->nullable(); // GET, POST, PUT, DELETE
            $table->unsignedBigInteger('user_id')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->timestamps();
            
            // Indexes for better performance
            $table->index(['action', 'module']);
            $table->index(['entity_type', 'entity_id']);
            $table->index(['user_id', 'created_at']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('acc_audit_logs');
    }
}; 