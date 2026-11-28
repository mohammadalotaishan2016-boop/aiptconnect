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
        Schema::create('product_search_selections', function (Blueprint $table) {
            $table->id();
            
            // Search details
            $table->string('search_term', 500);
            $table->enum('search_language', ['en', 'ar']);
            $table->unsignedBigInteger('country_id')->nullable();
            $table->integer('class')->nullable();
            
            // Selected product
            $table->unsignedBigInteger('selected_product_id')->nullable();
            $table->enum('match_type', ['exact', 'like', 'synonym', 'none']);
            $table->decimal('confidence_score', 5, 2)->nullable(); // 0-100
            
            // User tracking
            $table->unsignedBigInteger('user_id');
            $table->string('session_id', 100)->nullable();
            
            // Excel import tracking (if from Excel)
            $table->string('import_batch_id', 100)->nullable();
            $table->integer('excel_row_number')->nullable();
            
            // Additional metadata
            $table->text('notes')->nullable();
            
            // Timestamps
            $table->timestamps();
            
            // Indexes for performance
            $table->index('search_term');
            $table->index('user_id');
            $table->index('import_batch_id');
            $table->index('selected_product_id');
            $table->index('created_at');
            $table->index(['user_id', 'created_at']);
            
            // Foreign keys
            $table->foreign('country_id')
                  ->references('id')->on('countries')
                  ->onDelete('set null');
                  
            $table->foreign('selected_product_id')
                  ->references('id')->on('products_recognisers')
                  ->onDelete('cascade');
                  
            $table->foreign('user_id')
                  ->references('id')->on('users')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('product_search_selections');
    }
};
