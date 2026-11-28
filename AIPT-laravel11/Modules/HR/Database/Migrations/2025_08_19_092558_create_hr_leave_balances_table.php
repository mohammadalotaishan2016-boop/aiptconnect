<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrLeaveBalancesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_leave_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->integer('year');
            $table->enum('leave_type', ['vacation', 'sick_leave', 'personal_leave', 'maternity_leave', 'paternity_leave', 'bereavement_leave', 'jury_duty', 'military_leave', 'unpaid_leave'])->default('vacation');
            $table->integer('total_days');
            $table->integer('used_days')->default(0);
            $table->integer('remaining_days');
            $table->integer('carried_over_days')->default(0);
            $table->date('reset_date');
            $table->text('notes')->nullable();
            $table->json('custom_fields')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('cascade');
            
            $table->unique(['employee_id', 'year', 'leave_type']);
            $table->index(['employee_id', 'leave_type']);
            $table->index(['year', 'leave_type']);
            $table->index('reset_date');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_leave_balances');
    }
}
