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
        Schema::create('pt_transaction_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('pt_transactions')->onDelete('cascade');
            $table->text('comment');
            $table->enum('status', ['public', 'private'])->default('public');
            $table->string('file_path')->nullable();
            $table->foreignId('added_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pt_transaction_comments');
    }
};
