<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('hr_performances', function (Blueprint $table) {
            // Add missing competency rating columns
            $table->integer('job_knowledge')->nullable()->after('overall_score');
            $table->integer('quality_of_work')->nullable()->after('job_knowledge');
            $table->integer('quantity_of_work')->nullable()->after('quality_of_work');
            $table->integer('communication_skills')->nullable()->after('quantity_of_work');
            $table->integer('teamwork')->nullable()->after('communication_skills');
            $table->integer('initiative')->nullable()->after('teamwork');
            $table->integer('problem_solving')->nullable()->after('initiative');
            $table->integer('attendance_punctuality')->nullable()->after('problem_solving');
            
            // Add missing assessment columns
            $table->string('performance_level')->nullable()->after('attendance_punctuality');
            $table->integer('goals_achieved')->nullable()->after('performance_level');
            $table->integer('goals_missed')->nullable()->after('goals_achieved');
            $table->text('improvement_areas')->nullable()->after('goals_missed');
            $table->text('development_plan')->nullable()->after('improvement_areas');
            $table->text('training_recommendations')->nullable()->after('development_plan');
            $table->string('promotion_readiness')->nullable()->after('training_recommendations');
            $table->string('salary_recommendation')->nullable()->after('promotion_readiness');
            $table->text('comments')->nullable()->after('salary_recommendation');
            
            // Add audit columns
            $table->unsignedBigInteger('created_by')->nullable()->after('updated_at');
            $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
            
            // Add foreign key constraints
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('hr_performances', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropColumn([
                'job_knowledge', 'quality_of_work', 'quantity_of_work', 'communication_skills',
                'teamwork', 'initiative', 'problem_solving', 'attendance_punctuality',
                'performance_level', 'goals_achieved', 'goals_missed', 'improvement_areas',
                'development_plan', 'training_recommendations', 'promotion_readiness',
                'salary_recommendation', 'comments', 'created_by', 'updated_by'
            ]);
        });
    }
};
