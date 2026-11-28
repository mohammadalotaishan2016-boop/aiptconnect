<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrDocumentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_type')->nullable();
            $table->integer('file_size')->nullable();
            $table->enum('category', ['contract', 'policy', 'procedure', 'form', 'template', 'report', 'certificate', 'id_card', 'other'])->default('other');
            $table->enum('status', ['draft', 'active', 'archived', 'expired'])->default('draft');
            $table->enum('access_level', ['public', 'hr_only', 'managers_only', 'employees_only', 'restricted'])->default('hr_only');
            $table->unsignedBigInteger('uploaded_by');
            $table->unsignedBigInteger('documentable_id')->nullable();
            $table->string('documentable_type')->nullable();
            $table->date('effective_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->string('version')->nullable();
            $table->text('tags')->nullable();
            $table->boolean('requires_acknowledgment')->default(false);
            $table->boolean('is_confidential')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('uploaded_by')->references('id')->on('hr_employees')->onDelete('cascade');
            
            $table->index(['category', 'status']);
            $table->index(['access_level', 'status']);
            $table->index(['effective_date', 'expiry_date']);
            $table->index(['documentable_type', 'documentable_id']);
            $table->index('uploaded_by');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_documents');
    }
}
