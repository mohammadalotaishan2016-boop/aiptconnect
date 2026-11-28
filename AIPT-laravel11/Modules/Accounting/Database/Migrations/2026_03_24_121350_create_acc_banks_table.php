<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAccBanksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
   public function up(): void
{
    Schema::create('acc_banks', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
        $table->string('swift_code')->nullable();
        $table->char('currency', 3)->default('USD');
        $table->text('notes')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
        $table->softDeletes();
    });
}

public function down(): void
{
    Schema::dropIfExists('acc_banks');
}
}
