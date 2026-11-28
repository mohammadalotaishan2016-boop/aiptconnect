<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_client_updates', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('summary', 500);
            $table->text('body');
            $table->string('audience', 20)->default('all');
            $table->boolean('requires_acknowledgement')->default(true);
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'requires_acknowledgement', 'published_at'], 'portal_client_updates_pub_idx');
        });

        Schema::create('portal_client_update_targets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('portal_client_update_id');
            $table->unsignedBigInteger('portal_client_id');
            $table->timestamps();

            $table->foreign('portal_client_update_id', 'pcu_target_update_fk')
                ->references('id')->on('portal_client_updates')->cascadeOnDelete();
            $table->foreign('portal_client_id', 'pcu_target_client_fk')
                ->references('id')->on('portal_clients')->cascadeOnDelete();
            $table->unique(['portal_client_update_id', 'portal_client_id'], 'pcu_target_uq');
        });

        Schema::create('portal_client_update_acknowledgements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('portal_client_update_id');
            $table->unsignedBigInteger('portal_client_id');
            $table->timestamp('acknowledged_at');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();

            $table->foreign('portal_client_update_id', 'pcu_ack_update_fk')
                ->references('id')->on('portal_client_updates')->cascadeOnDelete();
            $table->foreign('portal_client_id', 'pcu_ack_client_fk')
                ->references('id')->on('portal_clients')->cascadeOnDelete();
            $table->unique(['portal_client_update_id', 'portal_client_id'], 'pcu_ack_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_client_update_acknowledgements');
        Schema::dropIfExists('portal_client_update_targets');
        Schema::dropIfExists('portal_client_updates');
    }
};
