<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrExcusesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_excuses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->date('date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->integer('duration_hours');
            $table->enum('type', ['late_arrival', 'early_departure', 'absence', 'other'])->default('other');
            $table->text('reason');
            $table->text('manager_notes')->nullable();
            $table->text('hr_notes')->nullable();
            $table->enum('status', ['pending', 'manager_approved', 'hr_approved', 'approved', 'rejected'])->default('pending');
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->unsignedBigInteger('hr_approver_id')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('rejected_by')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('attachment_path')->nullable();
            $table->boolean('is_emergency')->default(false);
            $table->enum('priority', ['low', 'normal', 'high'])->default('normal');
            $table->json('custom_fields')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->foreign('manager_id')->references('id')->on('hr_employees')->onDelete('set null');
            $table->foreign('hr_approver_id')->references('id')->on('hr_employees')->onDelete('set null');
            $table->foreign('approved_by')->references('id')->on('hr_employees')->onDelete('set null');
            $table->foreign('rejected_by')->references('id')->on('hr_employees')->onDelete('set null');
            
            $table->index(['employee_id', 'date']);
            $table->index(['status', 'type']);
            $table->index(['date', 'status']);
            $table->index('approved_by');
            $table->index(['manager_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_excuses');
    }
}
