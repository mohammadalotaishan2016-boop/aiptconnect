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
        Schema::table('products_recognisers', function (Blueprint $table) {
            // Add indexes for better search performance
            $table->index('class', 'idx_products_recognisers_class');
            $table->index('product_number', 'idx_products_recognisers_product_number');
            $table->index(['country_id', 'class'], 'idx_products_recognisers_country_class');
            
            // Add FULLTEXT indexes for natural language search
            // Note: These are already created in the original migration, but keeping here for reference
            // If they don't exist, uncomment the following:
            // DB::statement('ALTER TABLE products_recognisers ADD FULLTEXT INDEX ft_en_name (en_name)');
            // DB::statement('ALTER TABLE products_recognisers ADD FULLTEXT INDEX ft_ar_name (ar_name)');
            // DB::statement('ALTER TABLE products_recognisers ADD FULLTEXT INDEX ft_both_names (en_name, ar_name)');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('products_recognisers', function (Blueprint $table) {
            // Drop indexes
            $table->dropIndex('idx_products_recognisers_class');
            $table->dropIndex('idx_products_recognisers_product_number');
            $table->dropIndex('idx_products_recognisers_country_class');
            
            // Drop FULLTEXT indexes if created
            // DB::statement('ALTER TABLE products_recognisers DROP INDEX ft_en_name');
            // DB::statement('ALTER TABLE products_recognisers DROP INDEX ft_ar_name');
            // DB::statement('ALTER TABLE products_recognisers DROP INDEX ft_both_names');
        });
    }
};
