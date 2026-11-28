<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePortalActivityLogsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('portal_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('portal_client_id');
            $table->string('action')->comment('login, logout, view_trademark, download_document, etc.');
            $table->text('description')->nullable();
            $table->enum('related_type', ['trademark', 'patent', 'litigation_case', 'request', 'note', 'profile', 'general'])->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->json('metadata')->nullable()->comment('Additional context data');
            $table->timestamp('created_at')->nullable();
            
            $table->foreign('portal_client_id')->references('id')->on('portal_clients')->onDelete('cascade');
            
            $table->index('portal_client_id');
            $table->index('action');
            $table->index('created_at');
            $table->index(['related_type', 'related_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('portal_activity_logs');
    }
}

