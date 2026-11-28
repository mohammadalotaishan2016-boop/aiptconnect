<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trademark_synced_emails', function (Blueprint $table) {
            $table->id();
            $table->string('graph_message_id')->unique();
            $table->string('internet_message_id')->nullable()->index();
            $table->string('conversation_id')->nullable()->index();
            $table->string('subject')->nullable();
            $table->text('body_preview')->nullable();
            $table->longText('body_text')->nullable();
            $table->string('from_email')->nullable()->index();
            $table->string('from_name')->nullable();
            $table->json('to_emails')->nullable();
            $table->json('cc_emails')->nullable();
            $table->timestamp('received_at')->nullable()->index();
            $table->string('aiptref')->nullable()->index();
            $table->unsignedBigInteger('trademark_id')->nullable()->index();
            $table->enum('processing_status', [
                'pending',
                'matched',
                'updated',
                'needs_review',
                'failed',
                'dismissed',
            ])->default('pending')->index();
            $table->unsignedBigInteger('suggested_methode_id')->nullable();
            $table->unsignedBigInteger('suggested_procedure_id')->nullable();
            $table->unsignedBigInteger('applied_methode_id')->nullable();
            $table->unsignedBigInteger('applied_procedure_id')->nullable();
            $table->text('analysis_summary')->nullable();
            $table->text('processing_notes')->nullable();
            $table->text('error_message')->nullable();
            $table->boolean('auto_applied')->default(false);
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->foreign('trademark_id')
                ->references('id')
                ->on('trade_mark_tickets')
                ->nullOnDelete();
        });

        Schema::create('trademark_email_action_rules', function (Blueprint $table) {
            $table->id();
            $table->string('keyword');
            $table->enum('match_type', ['contains', 'regex'])->default('contains');
            $table->unsignedBigInteger('methode_id')->nullable();
            $table->unsignedBigInteger('procedure_id')->nullable();
            $table->unsignedSmallInteger('priority')->default(100);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'priority']);
        });

        Schema::create('trademark_email_sync_state', function (Blueprint $table) {
            $table->id();
            $table->string('mailbox')->unique();
            $table->text('delta_link')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->unsignedInteger('last_sync_count')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trademark_email_sync_state');
        Schema::dropIfExists('trademark_email_action_rules');
        Schema::dropIfExists('trademark_synced_emails');
    }
};
