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
        Schema::create('sec_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number')->unique();
            $table->string('title');
            $table->text('description');
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->enum('status', ['open', 'in_progress', 'pending', 'resolved', 'closed', 'cancelled'])->default('open');
            $table->enum('category', ['general', 'technical', 'billing', 'support', 'complaint', 'suggestion'])->default('general');
            
            // User relationships
            $table->bigInteger('created_by')->unsigned()->index()->nullable();
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->bigInteger('assigned_to')->unsigned()->index()->nullable();
            $table->foreign('assigned_to')->references('id')->on('users')->onDelete('set null');
            $table->bigInteger('department_id')->unsigned()->index()->nullable();
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');
            
            // Related ticket references
            $table->bigInteger('related_trademark_id')->unsigned()->index()->nullable();
            $table->foreign('related_trademark_id')->references('id')->on('trade_mark_tickets')->onDelete('set null');
            $table->bigInteger('related_litigation_id')->unsigned()->index()->nullable();
            $table->foreign('related_litigation_id')->references('id')->on('li_cases')->onDelete('set null');
            $table->bigInteger('related_patent_id')->unsigned()->index()->nullable();
            $table->foreign('related_patent_id')->references('id')->on('pt_patent_tkts')->onDelete('set null');
            
            // Timestamps and deadlines
            $table->timestamp('due_date')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            
            // Additional fields
            $table->text('resolution_notes')->nullable();
            $table->integer('estimated_hours')->nullable();
            $table->integer('actual_hours')->nullable();
            $table->decimal('estimated_cost', 10, 2)->nullable();
            $table->decimal('actual_cost', 10, 2)->nullable();
            
            // File attachments
            $table->json('attachments')->nullable();
            
            // Audit fields
            $table->bigInteger('last_updated_by')->unsigned()->index()->nullable();
            $table->foreign('last_updated_by')->references('id')->on('users')->onDelete('set null');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes for performance
            $table->index(['status', 'priority']);
            $table->index(['created_by', 'status']);
            $table->index(['assigned_to', 'status']);
            $table->index(['due_date']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('sec_tickets');
    }
};














