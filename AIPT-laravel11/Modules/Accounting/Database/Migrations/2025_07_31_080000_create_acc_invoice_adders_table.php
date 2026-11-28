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
        Schema::create('acc_invoice_adders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')
                  ->constrained('acc_invoices')
                  ->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['charge', 'discount'])->default('charge');
            $table->decimal('amount', 14, 2)->default(0);
            $table->char('currency', 3)->default('USD');
            $table->decimal('percentage', 5, 2)->nullable();
            $table->boolean('is_percentage')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            
            $table->index(['invoice_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('acc_invoice_adders');
    }
}; 