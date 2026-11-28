<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrAttendancesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->date('date');
            $table->time('check_in_time')->nullable();
            $table->time('check_out_time')->nullable();
            $table->time('break_start_time')->nullable();
            $table->time('break_end_time')->nullable();
            $table->integer('total_working_hours')->nullable();
            $table->integer('break_duration')->nullable();
            $table->integer('overtime_hours')->nullable();
            $table->enum('status', ['present', 'absent', 'late', 'early_departure', 'half_day', 'work_from_home', 'business_trip', 'sick_leave', 'vacation'])->default('present');
            $table->text('notes')->nullable();
            $table->string('location')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('device_info')->nullable();
            $table->enum('check_in_method', ['manual', 'biometric', 'card_swipe', 'mobile_app', 'web'])->default('manual');
            $table->enum('check_out_method', ['manual', 'biometric', 'card_swipe', 'mobile_app', 'web'])->default('manual');
            $table->boolean('is_approved')->default(false);
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->foreign('approved_by')->references('id')->on('hr_employees')->onDelete('set null');
            
            $table->unique(['employee_id', 'date']);
            $table->index(['date', 'status']);
            $table->index(['employee_id', 'date']);
            $table->index(['status', 'is_approved']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_attendances');
    }
}
