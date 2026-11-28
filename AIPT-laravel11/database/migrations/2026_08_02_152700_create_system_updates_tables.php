<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_updates', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('summary', 500);
            $table->text('body');
            $table->string('module_label')->nullable();
            $table->boolean('requires_acknowledgement')->default(true);
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'requires_acknowledgement', 'published_at'], 'system_updates_pub_ack_idx');
        });

        Schema::create('system_update_acknowledgements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('system_update_id')->constrained('system_updates')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('acknowledged_at');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();

            $table->unique(['system_update_id', 'user_id'], 'sys_update_user_ack_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_update_acknowledgements');
        Schema::dropIfExists('system_updates');
    }
};
