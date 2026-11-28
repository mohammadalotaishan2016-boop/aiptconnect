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
        Schema::create('poa_signatures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('poa_template_id');
            $table->string('document_reference')->unique(); // Unique reference for this signed document
            $table->json('variables_data'); // Store the filled variable values
            $table->longText('signature_data'); // Base64 signature image
            $table->string('signer_name');
            $table->string('signer_email')->nullable();
            $table->string('signer_ip');
            $table->string('signer_user_agent')->nullable();
            $table->timestamp('signed_at');
            $table->unsignedBigInteger('signed_by')->nullable(); // User ID if authenticated
            $table->text('signature_notes')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->string('verification_code')->nullable();
            $table->timestamps();
            
            $table->foreign('poa_template_id')->references('id')->on('poa_templates')->onDelete('cascade');
            $table->foreign('signed_by')->references('id')->on('users')->onDelete('set null');
            
            $table->index('document_reference');
            $table->index('signed_at');
            $table->index('poa_template_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('poa_signatures');
    }
};






