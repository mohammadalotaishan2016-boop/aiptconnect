<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trademark_ticket_files', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('trademark_id');
            $table->string('original_name');
            $table->string('stored_path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['trademark_id', 'created_at']);
            $table->index(['uploaded_by', 'created_at']);

            // Keep foreign keys non-blocking across environments (some installs may not have FKs)
            // but add them when possible.
            if (Schema::hasTable('trade_mark_tickets')) {
                $table->foreign('trademark_id')
                    ->references('id')
                    ->on('trade_mark_tickets')
                    ->onDelete('cascade');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trademark_ticket_files');
    }
};

