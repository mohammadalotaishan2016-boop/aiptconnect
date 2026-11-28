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
        Schema::create('excel_import_batches', function (Blueprint $table) {
            $table->id();
            
            // Batch tracking
            $table->string('batch_id', 100)->unique();
            
            // File details
            $table->string('original_filename', 255);
            $table->string('file_path', 500)->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->string('file_hash', 64)->nullable(); // SHA-256 hash
            
            // Processing details
            $table->integer('total_rows')->default(0);
            $table->integer('processed_rows')->default(0);
            $table->integer('successful_rows')->default(0);
            $table->integer('failed_rows')->default(0);
            $table->integer('skipped_rows')->default(0);
            
            // Settings used during import
            $table->unsignedBigInteger('default_country_id')->nullable();
            $table->integer('default_class')->nullable();
            $table->integer('start_row')->nullable();
            $table->integer('end_row')->nullable();
            $table->boolean('has_header_row')->default(false);
            
            // Status tracking
            $table->enum('status', [
                'pending',      // Uploaded, awaiting processing
                'processing',   // Currently being processed
                'review',       // Awaiting user confirmation
                'confirmed',    // User confirmed selections
                'completed',    // Successfully completed
                'failed',       // Processing failed
                'cancelled'     // User cancelled
            ])->default('pending');
            
            // Error tracking
            $table->text('error_message')->nullable();
            $table->json('validation_errors')->nullable();
            
            // User tracking
            $table->unsignedBigInteger('user_id');
            
            // Timestamps
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            
            // Indexes for performance
            $table->index('batch_id');
            $table->index('user_id');
            $table->index('status');
            $table->index('created_at');
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'created_at']);
            
            // Foreign keys
            $table->foreign('user_id')
                  ->references('id')->on('users')
                  ->onDelete('cascade');
                  
            $table->foreign('default_country_id')
                  ->references('id')->on('countries')
                  ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('excel_import_batches');
    }
};
