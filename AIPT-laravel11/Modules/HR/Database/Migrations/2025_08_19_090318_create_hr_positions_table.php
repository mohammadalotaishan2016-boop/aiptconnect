<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrPositionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_positions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('code')->unique();
            $table->unsignedBigInteger('department_id');
            $table->text('description')->nullable();
            $table->text('requirements')->nullable();
            $table->text('responsibilities')->nullable();
            $table->enum('level', ['entry', 'junior', 'mid', 'senior', 'lead', 'manager', 'director', 'executive'])->default('mid');
            $table->enum('type', ['full_time', 'part_time', 'contract', 'internship', 'freelance'])->default('full_time');
            $table->enum('status', ['active', 'inactive', 'filled', 'closed'])->default('active');
            $table->integer('min_salary')->nullable();
            $table->integer('max_salary')->nullable();
            $table->string('currency')->default('USD');
            $table->integer('headcount')->default(1);
            $table->integer('filled_count')->default(0);
            $table->date('open_date')->nullable();
            $table->date('close_date')->nullable();
            $table->json('benefits')->nullable();
            $table->json('skills_required')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('department_id')->references('id')->on('hr_departments')->onDelete('cascade');
            $table->index(['status', 'department_id']);
            $table->index(['level', 'type']);
            $table->index('code');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_positions');
    }
}
