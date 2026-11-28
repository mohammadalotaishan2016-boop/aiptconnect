<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sec_tickets', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->nullable()->after('category');
        });

        $defaults = [
            'general' => ['category_name' => 'General', 'description' => 'General inquiries and support', 'color' => 'primary'],
            'technical' => ['category_name' => 'Technical', 'description' => 'Technical issues and bugs', 'color' => 'danger'],
            'billing' => ['category_name' => 'Billing', 'description' => 'Billing and payment issues', 'color' => 'warning'],
            'support' => ['category_name' => 'Support', 'description' => 'Support requests', 'color' => 'info'],
            'complaint' => ['category_name' => 'Complaint', 'description' => 'Complaints', 'color' => 'danger'],
            'suggestion' => ['category_name' => 'Suggestion', 'description' => 'Suggestions', 'color' => 'success'],
        ];

        $sortOrder = (int) DB::table('categories')->max('sort_order');
        $idsBySlug = [];

        foreach ($defaults as $slug => $row) {
            $existingId = DB::table('categories')
                ->whereNull('deleted_at')
                ->whereRaw('LOWER(category_name) = ?', [strtolower($row['category_name'])])
                ->value('id');

            if ($existingId) {
                $idsBySlug[$slug] = (int) $existingId;
                continue;
            }

            $sortOrder++;
            $idsBySlug[$slug] = (int) DB::table('categories')->insertGetId([
                'category_name' => $row['category_name'],
                'description' => $row['description'],
                'color' => $row['color'],
                'is_active' => 1,
                'sort_order' => $sortOrder,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($idsBySlug as $slug => $id) {
            DB::table('sec_tickets')->where('category', $slug)->update(['category_id' => $id]);
        }

        Schema::table('sec_tickets', function (Blueprint $table) {
            $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
        });

        DB::statement('ALTER TABLE sec_tickets DROP COLUMN category');
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE sec_tickets ADD COLUMN category ENUM('general', 'technical', 'billing', 'support', 'complaint', 'suggestion') NULL AFTER status");

        $tickets = DB::table('sec_tickets')
            ->leftJoin('categories', 'categories.id', '=', 'sec_tickets.category_id')
            ->select('sec_tickets.id', 'categories.category_name')
            ->get();

        $allowed = ['general', 'technical', 'billing', 'support', 'complaint', 'suggestion'];

        foreach ($tickets as $ticket) {
            $slug = strtolower(trim((string) $ticket->category_name));
            DB::table('sec_tickets')->where('id', $ticket->id)->update([
                'category' => in_array($slug, $allowed, true) ? $slug : null,
            ]);
        }

        Schema::table('sec_tickets', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropColumn('category_id');
        });
    }
};
