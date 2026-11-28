<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('trademark_ticket_files')) {
            return;
        }

        Schema::table('trademark_ticket_files', function (Blueprint $table) {
            if (!Schema::hasColumn('trademark_ticket_files', 'visibility')) {
                $table->string('visibility')->default('ticket')->after('uploaded_by');
            }
            if (!Schema::hasColumn('trademark_ticket_files', 'allowed_user_ids')) {
                $table->json('allowed_user_ids')->nullable()->after('visibility');
            }
            if (!Schema::hasColumn('trademark_ticket_files', 'allowed_role_ids')) {
                $table->json('allowed_role_ids')->nullable()->after('allowed_user_ids');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('trademark_ticket_files')) {
            return;
        }

        Schema::table('trademark_ticket_files', function (Blueprint $table) {
            if (Schema::hasColumn('trademark_ticket_files', 'allowed_role_ids')) {
                $table->dropColumn('allowed_role_ids');
            }
            if (Schema::hasColumn('trademark_ticket_files', 'allowed_user_ids')) {
                $table->dropColumn('allowed_user_ids');
            }
            if (Schema::hasColumn('trademark_ticket_files', 'visibility')) {
                $table->dropColumn('visibility');
            }
        });
    }
};

