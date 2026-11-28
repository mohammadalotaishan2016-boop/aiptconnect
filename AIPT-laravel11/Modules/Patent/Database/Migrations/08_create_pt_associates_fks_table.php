<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pt_associates_fks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('associate_id');
            $table->unsignedBigInteger('table_id'); // ID للتذكرة
            $table->string('table_type'); // نوع الجدول (مثلاً: pt_patent_tkts)
            $table->unsignedBigInteger('added_by')->nullable();
            $table->timestamps();

            // العلاقات
            $table->foreign('associate_id')->references('id')->on('pt_associates')->onDelete('cascade');
            $table->foreign('added_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pt_associates_fks');
    }
};
