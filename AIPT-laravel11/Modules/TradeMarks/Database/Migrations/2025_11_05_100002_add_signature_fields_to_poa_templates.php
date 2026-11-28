<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('poa_templates', function (Blueprint $table) {
            $table->boolean('requires_signature')->default(false)->after('is_active');
            $table->string('signature_field_label')->nullable()->after('requires_signature');
            $table->text('signature_instructions')->nullable()->after('signature_field_label');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('poa_templates', function (Blueprint $table) {
            $table->dropColumn(['requires_signature', 'signature_field_label', 'signature_instructions']);
        });
    }
};






