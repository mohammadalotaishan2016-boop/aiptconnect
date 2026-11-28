<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pt_histories', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->longText('comment')->nullable();
            $table->string('file_path')->nullable();
            $table->unsignedBigInteger('table_id')->nullable();
            $table->string('table_type')->nullable();
            $table->unsignedBigInteger('added_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pt_histories');
    }
};
