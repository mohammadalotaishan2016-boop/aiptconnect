<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('trademark_change_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('trademark_id');
            $table->unsignedBigInteger('old_methode_id')->nullable();
            $table->unsignedBigInteger('new_methode_id')->nullable();
            $table->unsignedBigInteger('old_procedure_id')->nullable();
            $table->unsignedBigInteger('new_procedure_id')->nullable();
            $table->text('change_reason')->nullable();
            $table->unsignedBigInteger('changed_by');
            $table->timestamps();
            
            // Foreign key constraints
            $table->foreign('trademark_id')->references('id')->on('trade_mark_tickets')->onDelete('cascade');
            $table->foreign('old_methode_id')->references('id')->on('methodes')->onDelete('set null');
            $table->foreign('new_methode_id')->references('id')->on('methodes')->onDelete('set null');
            $table->foreign('old_procedure_id')->references('id')->on('procedures')->onDelete('set null');
            $table->foreign('new_procedure_id')->references('id')->on('procedures')->onDelete('set null');
            $table->foreign('changed_by')->references('id')->on('users')->onDelete('cascade');
            
            // Indexes for better performance
            $table->index('trademark_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trademark_change_logs');
    }
};