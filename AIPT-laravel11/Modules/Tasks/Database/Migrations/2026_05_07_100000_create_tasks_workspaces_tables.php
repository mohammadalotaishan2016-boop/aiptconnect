<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks_workspaces', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 150);
            $table->string('slug', 160)->unique();
            $table->text('description')->nullable();
            $table->string('color', 12)->default('#0d6efd');
            $table->string('icon', 64)->nullable();
            $table->unsignedBigInteger('owner_id');
            $table->json('settings')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['owner_id', 'archived_at']);
        });

        Schema::create('tasks_workspace_members', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('user_id');
            $table->enum('role', ['owner', 'admin', 'member', 'viewer'])->default('member');
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'user_id']);
            $table->index(['user_id']);
        });

        Schema::create('tasks_status_columns', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('workspace_id');
            $table->string('key', 64);
            $table->string('label', 96);
            $table->string('color', 12)->default('#6c757d');
            $table->enum('category', ['backlog', 'active', 'done'])->default('backlog');
            $table->unsignedSmallInteger('position')->default(0);
            $table->unsignedSmallInteger('wip_limit')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'key']);
            $table->index(['workspace_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks_status_columns');
        Schema::dropIfExists('tasks_workspace_members');
        Schema::dropIfExists('tasks_workspaces');
    }
};
