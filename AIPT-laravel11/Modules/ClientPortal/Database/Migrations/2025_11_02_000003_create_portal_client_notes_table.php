<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePortalClientNotesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('portal_client_notes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('portal_client_id');
            $table->enum('related_type', ['trademark', 'patent', 'litigation_case', 'request', 'general'])->comment('Type of item this note is attached to');
            $table->unsignedBigInteger('related_id')->nullable()->comment('ID of the related item (nullable for general notes)');
            $table->text('note');
            $table->enum('visibility', ['client', 'staff', 'both'])->default('both')->comment('Who can see this note');
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->boolean('is_resolved')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->enum('created_by_type', ['client', 'staff'])->default('client');
            $table->unsignedBigInteger('created_by')->nullable()->comment('ID of user (staff) or portal_client who created');
            $table->unsignedBigInteger('resolved_by')->nullable()->comment('Staff user who resolved');
            $table->json('attachments')->nullable()->comment('File attachments');
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('portal_client_id')->references('id')->on('portal_clients')->onDelete('cascade');
            $table->foreign('resolved_by')->references('id')->on('users')->onDelete('set null');
            
            $table->index('portal_client_id');
            $table->index(['related_type', 'related_id']);
            $table->index('is_resolved');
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
        Schema::dropIfExists('portal_client_notes');
    }
}

