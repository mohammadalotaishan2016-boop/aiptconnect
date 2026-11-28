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
        Schema::table('trade_mark_tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('trade_mark_tickets', 'approval_status')) {
                $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending')->after('client_comments');
            }
            if (!Schema::hasColumn('trade_mark_tickets', 'approved_by')) {
                $table->bigInteger('approved_by')->unsigned()->nullable()->after('approval_status');
                $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            }
            if (!Schema::hasColumn('trade_mark_tickets', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
        });
        
        // Add index separately after columns are created
        // Note: We'll add the index in a separate migration if needed, or just add it here
        // Laravel will handle duplicate index errors gracefully
        try {
            Schema::table('trade_mark_tickets', function (Blueprint $table) {
                if (Schema::hasColumn('trade_mark_tickets', 'approval_status')) {
                    $table->index('approval_status');
                }
            });
        } catch (\Exception $e) {
            // Index might already exist, ignore the error
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('trade_mark_tickets', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropIndex(['approval_status']);
            $table->dropColumn(['approval_status', 'approved_by', 'approved_at']);
        });
    }
};
