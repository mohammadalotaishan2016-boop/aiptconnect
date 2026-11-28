<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Add column first (must match acc_issuer_branches.id: unsigned bigint)
        Schema::table('acc_invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('issuer_branch_id')->nullable()->after('notes');
        });
        // Add foreign key in a separate step to avoid errno 150 (constraint incorrectly formed)
        Schema::table('acc_invoices', function (Blueprint $table) {
            $table->foreign('issuer_branch_id')->references('id')->on('acc_issuer_branches')->onDelete('set null');
        });

        // Migrate existing issuer_branch text: create branch rows and link
        $distinct = DB::table('acc_invoices')->whereNotNull('issuer_branch')->where('issuer_branch', '!=', '')->distinct()->pluck('issuer_branch');
        $map = [];
        foreach ($distinct as $name) {
            $id = DB::table('acc_issuer_branches')->insertGetId(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            $map[$name] = $id;
        }
        foreach ($map as $name => $branchId) {
            DB::table('acc_invoices')->where('issuer_branch', $name)->update(['issuer_branch_id' => $branchId]);
        }

        Schema::table('acc_invoices', function (Blueprint $table) {
            $table->dropColumn('issuer_branch');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('acc_invoices', function (Blueprint $table) {
            $table->string('issuer_branch', 255)->nullable()->after('notes');
        });
        $pairs = DB::table('acc_issuer_branches')->pluck('name', 'id');
        foreach ($pairs as $branchId => $name) {
            DB::table('acc_invoices')->where('issuer_branch_id', $branchId)->update(['issuer_branch' => $name]);
        }
        Schema::table('acc_invoices', function (Blueprint $table) {
            $table->dropForeign(['issuer_branch_id']);
            $table->dropColumn('issuer_branch_id');
        });
    }
};
