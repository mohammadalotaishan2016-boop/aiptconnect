<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pt_annual_fee_reminder_logs')) {
            return;
        }

        Schema::create('pt_annual_fee_reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('deadline_id');
            $table->string('stage', 40);
            // The date the stage refers to (due date, grace end or penalty tier start); a changed date re-arms the stage.
            $table->date('reference_date');
            $table->unsignedBigInteger('event_id')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['deadline_id', 'stage', 'reference_date'], 'pt_af_reminder_unique');
            $table->index('event_id', 'pt_af_reminder_event_idx');
            $table->foreign('deadline_id', 'pt_af_reminder_deadline_fk')
                ->references('id')->on('pt_annual_fee_deadlines')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pt_annual_fee_reminder_logs');
    }
};
