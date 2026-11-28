<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCompanyTasksTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ct_teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('name');
            $table->foreignId('lead_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['department_id', 'name']);
        });

        Schema::create('ct_team_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('ct_teams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['team_id', 'user_id']);
            $table->index(['user_id', 'team_id']);
        });

        Schema::create('ct_ticket_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['department_id', 'deleted_at']);
        });

        Schema::create('ct_ticket_template_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('ct_ticket_templates')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['template_id', 'position']);
        });

        Schema::create('ct_ticket_template_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('ct_ticket_templates')->cascadeOnDelete();
            $table->string('label');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['template_id', 'position']);
        });

        Schema::create('ct_boards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('scope_type', ['department', 'team', 'personal'])->default('department');
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('team_id')->nullable()->constrained('ct_teams')->nullOnDelete();
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['scope_type', 'department_id']);
            $table->index(['scope_type', 'team_id']);
            $table->index(['scope_type', 'owner_user_id']);
        });

        Schema::create('ct_board_columns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained('ct_boards')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('wip_limit')->nullable();
            $table->timestamps();

            $table->index(['board_id', 'position']);
        });

        Schema::create('ct_recurring_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->nullable()->constrained('ct_ticket_templates')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('schedule_type', ['daily', 'weekly', 'monthly'])->default('daily');
            $table->string('timezone')->default('UTC');
            $table->string('cron')->nullable();
            $table->unsignedInteger('every_n_days')->nullable();
            $table->json('days_of_week')->nullable();
            $table->unsignedInteger('day_of_month')->nullable();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('team_id')->nullable()->constrained('ct_teams')->nullOnDelete();
            $table->foreignId('default_assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->timestamp('last_generated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['schedule_type', 'deleted_at']);
            $table->index(['team_id', 'deleted_at']);
        });

        Schema::create('ct_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('ct_tickets')->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('ct_ticket_templates')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('team_id')->nullable()->constrained('ct_teams')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('current_assignee_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('title');
            $table->longText('description')->nullable();
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->enum('status', ['draft', 'open', 'in_progress', 'blocked', 'done', 'cancelled'])->default('open');
            $table->timestamp('due_at')->nullable();

            $table->foreignId('board_id')->nullable()->constrained('ct_boards')->nullOnDelete();
            $table->foreignId('column_id')->nullable()->constrained('ct_board_columns')->nullOnDelete();

            $table->boolean('is_recurring')->default(false);
            $table->foreignId('recurring_rule_id')->nullable()->constrained('ct_recurring_rules')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['current_assignee_id', 'status', 'deleted_at']);
            $table->index(['team_id', 'status', 'deleted_at']);
            $table->index(['department_id', 'status', 'deleted_at']);
            $table->index(['parent_id', 'deleted_at']);
        });

        Schema::create('ct_ticket_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('ct_tickets')->cascadeOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_to')->constrained('users')->cascadeOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['ticket_id', 'created_at']);
            $table->index(['assigned_to', 'created_at']);
        });

        Schema::create('ct_ticket_responsibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('ct_tickets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('role', ['owner', 'reviewer', 'worker', 'observer'])->default('worker');
            $table->text('responsibility_text');
            $table->timestamps();

            $table->unique(['ticket_id', 'user_id', 'role']);
            $table->index(['user_id', 'ticket_id']);
        });

        Schema::create('ct_ticket_column_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('ct_tickets')->cascadeOnDelete();
            $table->foreignId('from_column_id')->nullable()->constrained('ct_board_columns')->nullOnDelete();
            $table->foreignId('to_column_id')->nullable()->constrained('ct_board_columns')->nullOnDelete();
            $table->foreignId('moved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['ticket_id', 'created_at']);
        });

        Schema::create('ct_chat_threads', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['ticket', 'general', 'group', 'direct'])->default('ticket');
            $table->foreignId('ticket_id')->nullable()->constrained('ct_tickets')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'ticket_id']);
        });

        Schema::create('ct_chat_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_id')->constrained('ct_chat_threads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('role', ['member', 'admin'])->default('member');
            $table->timestamp('muted_until')->nullable();
            $table->timestamps();

            $table->unique(['thread_id', 'user_id']);
            $table->index(['user_id', 'thread_id']);
        });

        Schema::create('ct_chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_id')->constrained('ct_chat_threads')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['text', 'system', 'voice'])->default('text');
            $table->longText('body')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['thread_id', 'created_at']);
        });

        Schema::create('ct_chat_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('ct_chat_messages')->cascadeOnDelete();
            $table->enum('kind', ['file', 'image', 'voice'])->default('file');
            $table->string('disk')->default('public');
            $table->string('path');
            $table->string('filename');
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['message_id', 'kind']);
        });

        Schema::create('ct_ticket_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('ct_tickets')->cascadeOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->text('url')->nullable();
            $table->string('method')->nullable();
            $table->timestamps();

            $table->index(['ticket_id', 'created_at']);
            $table->index(['action', 'created_at']);
        });

        Schema::create('ct_system_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->text('url')->nullable();
            $table->string('method')->nullable();
            $table->timestamps();

            $table->index(['action', 'created_at']);
            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('ct_ticket_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('ct_tickets')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['ticket_id', 'created_at']);
            $table->index(['reviewer_id', 'created_at']);
        });

        Schema::create('ct_recurring_instances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recurring_rule_id')->constrained('ct_recurring_rules')->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained('ct_tickets')->cascadeOnDelete();
            $table->timestamp('run_at');
            $table->timestamps();

            $table->unique(['recurring_rule_id', 'run_at']);
            $table->index(['ticket_id', 'run_at']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ct_recurring_instances');
        Schema::dropIfExists('ct_ticket_reviews');
        Schema::dropIfExists('ct_system_logs');
        Schema::dropIfExists('ct_ticket_logs');
        Schema::dropIfExists('ct_chat_attachments');
        Schema::dropIfExists('ct_chat_messages');
        Schema::dropIfExists('ct_chat_participants');
        Schema::dropIfExists('ct_chat_threads');
        Schema::dropIfExists('ct_ticket_column_states');
        Schema::dropIfExists('ct_ticket_responsibilities');
        Schema::dropIfExists('ct_ticket_assignments');
        Schema::dropIfExists('ct_tickets');
        Schema::dropIfExists('ct_recurring_rules');
        Schema::dropIfExists('ct_board_columns');
        Schema::dropIfExists('ct_boards');
        Schema::dropIfExists('ct_ticket_template_checklists');
        Schema::dropIfExists('ct_ticket_template_steps');
        Schema::dropIfExists('ct_ticket_templates');
        Schema::dropIfExists('ct_team_users');
        Schema::dropIfExists('ct_teams');
    }
}
