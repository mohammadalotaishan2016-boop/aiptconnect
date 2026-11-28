<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check if "Office Action" transaction type already exists
        $exists = DB::table('actions_type_transactions')
            ->where('name', 'Office Action')
            ->where('department_id', 2)
            ->exists();

        if (!$exists) {
            // Default role_ranks structure - adjust role_ids as needed for your system
            // This is a basic approval sequence, you may need to adjust based on your actual roles
            $roleRanks = json_encode([
                ['role_id' => 2, 'rank' => 1],  // First approval role
                ['role_id' => 4, 'rank' => 2],  // Second approval role
                ['role_id' => 5, 'rank' => 3]   // Third approval role
            ]);

            DB::table('actions_type_transactions')->insert([
                'name' => 'Office Action',
                'department_id' => 2, // Trademarks Department
                'role_ranks' => $roleRanks,
                'has_bills' => 0, // Set to 1 if this transaction type requires bills
                'draft' => null, // You can set a default draft text if needed
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove the Office Action transaction type
        DB::table('actions_type_transactions')
            ->where('name', 'Office Action')
            ->where('department_id', 2)
            ->delete();
    }
};

