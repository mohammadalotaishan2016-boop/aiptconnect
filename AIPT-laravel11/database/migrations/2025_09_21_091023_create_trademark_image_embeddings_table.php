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
        Schema::create('trademark_image_embeddings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('trademark_id');
            $table->string('image_path');
            $table->text('image_embedding'); // JSON encoded vector
            $table->string('image_hash')->unique(); // For duplicate detection
            $table->json('image_features')->nullable(); // Additional features like colors, shapes
            $table->decimal('similarity_threshold', 5, 4)->default(0.7); // Default similarity threshold
            $table->timestamps();
            
            // Foreign key constraint
            $table->foreign('trademark_id')->references('id')->on('trade_mark_tickets')->onDelete('cascade');
            
            // Indexes for performance
            $table->index(['trademark_id']);
            $table->index(['image_hash']);
        });
        
        // Create similarity results table
        Schema::create('trademark_similarity_results', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('source_trademark_id');
            $table->unsignedBigInteger('target_trademark_id');
            $table->decimal('similarity_score', 5, 4);
            $table->json('similarity_details')->nullable(); // Additional analysis details
            $table->boolean('is_manual_review')->default(false);
            $table->text('review_notes')->nullable();
            $table->timestamps();
            
            // Foreign key constraints
            $table->foreign('source_trademark_id')->references('id')->on('trade_mark_tickets')->onDelete('cascade');
            $table->foreign('target_trademark_id')->references('id')->on('trade_mark_tickets')->onDelete('cascade');
            
            // Indexes
            $table->index(['source_trademark_id', 'similarity_score'], 'tm_sim_source_score_idx');
            $table->index(['target_trademark_id', 'similarity_score'], 'tm_sim_target_score_idx');
            $table->unique(['source_trademark_id', 'target_trademark_id'], 'tm_sim_unique_idx');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('trademark_similarity_results');
        Schema::dropIfExists('trademark_image_embeddings');
    }
};