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
        Schema::create('actions_type_transactions', function (Blueprint $table) {
            $table->id(); // bigint unsigned, primary key, auto increment
            $table->string('name', 255);
            $table->json('role_ranks'); // JSON + validation
            $table->unsignedBigInteger('department_id');
            $table->boolean('has_bills');
            $table->timestamps();

            // لو في جدول departments ممكن نربط FK
            // $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('actions_type_transactions');
    }
};
