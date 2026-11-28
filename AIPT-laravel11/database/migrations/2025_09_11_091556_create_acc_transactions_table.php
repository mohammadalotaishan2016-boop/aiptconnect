<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('acc_transactions', function (Blueprint $table) {
            $table->id(); // bigint unsigned, primary key
            $table->string('aiptref')->nullable();
            $table->string('clientref')->nullable();
            $table->unsignedBigInteger('type_transactions_id');
            $table->string('status')->nullable();
            $table->longText('role_ranks')->nullable(); // مع check json_valid في الـ SQL، بس Laravel/MySQL مش بيدعم check هنا مباشرة
            $table->unsignedBigInteger('department_id');
            $table->string('country');
            $table->date('deadline')->nullable();
            $table->date('bill_deadline')->nullable();
            $table->string('type');
            $table->unsignedBigInteger('id_type');
            $table->string('procedure');
            $table->decimal('value', 20, 8)->default(1.00000000);
            $table->string('exchangeRate');
            $table->string('currency', 10)->default('SAR');
            $table->string('currency_code', 10)->nullable();
            $table->decimal('value_usd', 20, 8)->default(1.00000000);
            $table->text('description')->nullable();
            $table->string('related_table');
            $table->unsignedBigInteger('related_id');
            $table->boolean('has_bills');
            $table->string('InvoiceNo');
            $table->enum('bill_status', ['paid', 'non_paid', 'paid_partially', ''])->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            // تقدر تضيف علاقات FK لو عندك الجداول موجودة:
            // $table->foreign('type_transactions_id')->references('id')->on('actions_type_transactions')->onDelete('cascade');
            // $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
            // $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('acc_transactions');
    }
};
