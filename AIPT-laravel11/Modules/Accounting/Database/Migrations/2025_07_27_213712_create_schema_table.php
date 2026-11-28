<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateSchemaTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

// clients
        Schema::create('acc_clients', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('name');
            $table->string('email')->nullable()->index();
            $table->string('phone')->nullable();
            $table->text('billing_address')->nullable();
            $table->bigInteger('country_id')->unsigned()->index()->nullable();
            $table->foreign('country_id')->references('id')->on('countries')->onDelete('cascade')->onUpdate('cascade');
            $table->bigInteger('added_by')->unsigned()->index()->nullable();
            $table->foreign('added_by')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('acc_sections', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('section_name', 999);
            $table->text('description')->nullable();
            $table->bigInteger('added_by')->unsigned()->index()->nullable();
            $table->foreign('added_by')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->timestamps();
        });

        Schema::create('acc_services', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('service_name', 999);
            $table->string('section_name', 999);
            $table->text('description')->nullable();
            $table->bigInteger('acc_sections_id')->unsigned()->index()->nullable();
            $table->foreign('acc_sections_id')->references('id')->on('acc_sections')->onDelete('cascade')->onUpdate('cascade');
            $table->timestamps();
        });

        // invoice_taxes
        // Schema::create('acc_invoice_taxes', function (Blueprint $table) {
        //     $table->id();
        //     $table->foreignId('invoice_id')
        //           ->constrained('acc_invoices')
        //           ->cascadeOnDelete();
        //     $table->string('tax_code');
        //     $table->decimal('rate', 5, 2);
        //     $table->decimal('amount', 14, 2);
        //     $table->timestamps();
        //     $table->index('invoice_id');
        // });

        // invoices
        Schema::create('acc_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')
                  ->constrained('acc_clients')
                  ->cascadeOnDelete();
            $table->string('invoice_number')->unique();
            $table->date('invoice_date');
            $table->enum('status', ['draft','issued','paid','cancelled','paid_partial','non_paid'])
                  ->default('draft');
         
            $table->decimal('tax_percentage', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('gross_amount', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->bigInteger('added_by')->unsigned()->index()->nullable();
            $table->foreign('added_by')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['client_id','status']);
            $table->index('invoice_date');
           
        });

        // invoice_items
        Schema::create('acc_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')
                  ->constrained('acc_invoices')
                  ->cascadeOnDelete();
            $table->bigInteger('acc_sections_id')->unsigned()->index()->nullable();
            $table->foreign('acc_sections_id')->references('id')->on('acc_sections')->onDelete('cascade')->onUpdate('cascade');
            $table->bigInteger('acc_services_id')->unsigned()->index()->nullable();
            $table->foreign('acc_services_id')->references('id')->on('acc_services')->onDelete('cascade')->onUpdate('cascade');
            //$table->bigInteger('acc_invoice_taxes_id')->unsigned()->index()->nullable();
            //$table->foreign('acc_invoice_taxes_id')->references('id')->on('acc_invoice_taxes')->onDelete('cascade')->onUpdate('cascade');

            
            $table->string('description');
            $table->integer('quantity')->default(1);
            $table->char('currency', 3)->default('USD');
            $table->decimal('from_amount', 14, 2)->default(0);
            $table->char('from_currency', 3)->default('USD');
            $table->decimal('exchange_rate', 16, 8);
            $table->decimal('to_amount', 14, 2)->default(0);
            $table->char('to_currency', 3)->default('USD');
            $table->decimal('line_net', 14, 2);
            
            $table->decimal('tax_percentage', 14, 2);

            $table->decimal('tax_value', 14, 2);


            $table->decimal('line_gross', 14, 2);
            $table->timestamps();
            $table->index('invoice_id');
        });

        

        // invoice_payments
        Schema::create('acc_invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')
                  ->constrained('acc_invoices')
                  ->cascadeOnDelete();
            $table->enum('method', ['bank_transfer','credit_card','cash','other']);
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3);
            $table->decimal('exchange_rate', 16, 8);
            $table->date('paid_on');
            $table->string('transaction_ref')->nullable();
            $table->timestamps();
            $table->index(['invoice_id','paid_on']);
        });

        // attachments (polymorphic)
        Schema::create('acc_attachments', function (Blueprint $table) {
            $table->id();
            $table->morphs('attachable');
            $table->string('filename');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('path');
            $table->timestamps();
        });

        // Statements header (per client, per period)
        Schema::create('acc_statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')
                  ->constrained('acc_clients')
                  ->cascadeOnDelete();
            $table->bigInteger('country_id')->unsigned()->index()->nullable();
            $table->foreign('country_id')->references('id')->on('countries')->onDelete('cascade')->onUpdate('cascade');
            $table->bigInteger('added_by')->unsigned()->index()->nullable();
            $table->date('period_start')
                  ->comment('Start date for statement');
            $table->date('period_end')->nullable()
                  ->comment('End date (optional)');

            // snapshot of opening balances
            $table->decimal('opening_balance_usd', 14, 2)->default(0);
            $table->decimal('opening_balance_sar', 14, 2)->default(0);

            $table->timestamps();
        });

        // Individual lines within each statement
        Schema::create('acc_statement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('statement_id')
                  ->constrained('acc_statements')
                  ->cascadeOnDelete();

            $table->date('date')
                  ->comment('Date of invoice or transaction');
            $table->foreignId('invoice_id')->nullable()
                  ->constrained('acc_invoices')
                  ->nullOnDelete()
                  ->comment('Optional link to invoice');

            $table->string('particulars')
                  ->comment('Description or particulars');
            $table->integer('line_no')->nullable()
                  ->comment('Sequence or document number');

            // fee breakdown
            $table->decimal('official_fees', 14, 2)->default(0);
            $table->decimal('attorney_fees', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('vat_amount', 14, 2)->default(0);
            $table->decimal('total_fees', 14, 2)->default(0);

            // currency & rates
            $table->decimal('exchange_rate', 16, 8)
                  ->comment('Rate used for USD ↔ SAR conversions');

            // movements & balances
            $table->decimal('debit_usd', 14, 2)->default(0)
                  ->comment('Amount debited in USD');
            $table->decimal('payment_sar', 14, 2)->default(0)
                  ->comment('Payment recorded in SAR');
            $table->decimal('credit_usd', 14, 2)->default(0)
                  ->comment('Credit in USD');
            $table->decimal('balance_sar', 14, 2)->default(0)
                  ->comment('Running balance in SAR');
            $table->decimal('balance_usd', 14, 2)->default(0)
                  ->comment('Running balance in USD');

            $table->text('remarks')->nullable();

            $table->timestamps();

            $table->index(['statement_id', 'date']);
        });

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('schema');
    }
}
