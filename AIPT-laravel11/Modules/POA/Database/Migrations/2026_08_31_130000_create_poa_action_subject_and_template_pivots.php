<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poa_action_subject_matter', function (Blueprint $table) {
            $table->unsignedBigInteger('action_id');
            $table->unsignedBigInteger('subject_matter_id');
            $table->primary(['action_id', 'subject_matter_id']);
            $table->foreign('action_id')->references('id')->on('poa_actions')->cascadeOnDelete();
            $table->foreign('subject_matter_id')->references('id')->on('poa_subject_matters')->cascadeOnDelete();
        });

        Schema::create('poa_template_actions', function (Blueprint $table) {
            $table->unsignedBigInteger('template_id');
            $table->unsignedBigInteger('action_id');
            $table->primary(['template_id', 'action_id']);
            $table->foreign('template_id')->references('id')->on('poa_templates')->cascadeOnDelete();
            $table->foreign('action_id')->references('id')->on('poa_actions')->cascadeOnDelete();
        });

        Schema::create('poa_template_subject_matters', function (Blueprint $table) {
            $table->unsignedBigInteger('template_id');
            $table->unsignedBigInteger('subject_matter_id');
            $table->primary(['template_id', 'subject_matter_id']);
            $table->foreign('template_id')->references('id')->on('poa_templates')->cascadeOnDelete();
            $table->foreign('subject_matter_id')->references('id')->on('poa_subject_matters')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poa_template_subject_matters');
        Schema::dropIfExists('poa_template_actions');
        Schema::dropIfExists('poa_action_subject_matter');
    }
};
