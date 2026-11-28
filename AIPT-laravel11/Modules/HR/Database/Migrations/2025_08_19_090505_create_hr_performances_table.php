<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrPerformancesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_performances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('reviewer_id');
            $table->enum('review_type', ['self_assessment', 'peer_review', 'manager_review', 'hr_review', '360_degree'])->default('manager_review');
            $table->enum('review_period', ['monthly', 'quarterly', 'semi_annual', 'annual'])->default('annual');
            $table->date('review_date');
            $table->date('next_review_date');
            $table->enum('overall_rating', ['excellent', 'very_good', 'good', 'satisfactory', 'needs_improvement', 'unsatisfactory'])->default('good');
            $table->decimal('overall_score', 3, 1)->nullable();
            $table->text('strengths')->nullable();
            $table->text('areas_for_improvement')->nullable();
            $table->text('goals')->nullable();
            $table->text('achievements')->nullable();
            $table->text('challenges')->nullable();
            $table->text('support_needed')->nullable();
            $table->text('career_aspirations')->nullable();
            $table->text('reviewer_comments')->nullable();
            $table->text('employee_comments')->nullable();
            $table->text('hr_comments')->nullable();
            $table->enum('status', ['draft', 'submitted', 'in_review', 'completed', 'archived'])->default('draft');
            $table->boolean('is_acknowledged')->default(false);
            $table->timestamp('acknowledged_at')->nullable();
            $table->json('kpi_scores')->nullable();
            $table->json('competency_scores')->nullable();
            $table->string('document_path')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->foreign('reviewer_id')->references('id')->on('hr_employees')->onDelete('cascade');
            
            $table->index(['employee_id', 'review_period']);
            $table->index(['reviewer_id', 'status']);
            $table->index(['review_date', 'next_review_date']);
            $table->index(['overall_rating', 'status']);
            $table->index('overall_score');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_performances');
    }
}
