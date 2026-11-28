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
        Schema::create('pt_application_changes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('application_id'); // Patent application ID
            $table->string('application_type')->default('pt_patent_tkts'); // Application type
            $table->string('change_type'); // create, update, delete, status_change, etc.
            $table->string('field_name')->nullable(); // Field that was changed
            $table->text('old_value')->nullable(); // Previous value
            $table->text('new_value')->nullable(); // New value
            $table->json('metadata')->nullable(); // Additional context data
            $table->string('section')->nullable(); // main_application, country_details, clients, applicants, etc.
            $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->text('description')->nullable(); // Human-readable description
            $table->boolean('is_system_change')->default(false); // System vs user change
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->unsignedBigInteger('changed_by')->nullable(); // User who made the change
            $table->timestamp('changed_at');
            $table->timestamps();

            // Indexes for performance
            $table->index(['application_id', 'application_type']);
            $table->index(['change_type']);
            $table->index(['changed_by']);
            $table->index(['changed_at']);
            $table->index(['section']);
            $table->index(['severity']);

            // Foreign key constraints
            $table->foreign('changed_by')
                  ->references('id')
                  ->on('users')
                  ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pt_application_changes');
    }
};
