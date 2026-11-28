<?php

namespace Database\Seeders;

use App\Models\SystemUpdate;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SystemUpdatesSeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::firstOrCreate(
            ['name' => 'system-updates.manage', 'guard_name' => 'web']
        );

        foreach (['Super Admin', 'Admin', 'manager'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role && !$role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        }

        // Also attach to Spatie role matching users.role_id = 1 if present
        $roleId1 = Role::find(1);
        if ($roleId1 && !$roleId1->hasPermissionTo($permission)) {
            $roleId1->givePermissionTo($permission);
        }

        if (SystemUpdate::where('title', 'New: Instruction Sheet Trademark Filing')->exists()) {
            return;
        }

        SystemUpdate::create([
            'title' => 'New: Instruction Sheet Trademark Filing',
            'summary' => 'You can now export an Instruction Sheet PDF from any trademark ticket. Fill missing fields (address, priority, goods), then download.',
            'body' => implode("\n", [
                "WHAT",
                "A new button \"Instruction Sheet\" was added on Trademark Details.",
                "",
                "WHY",
                "Generate the official Instruction Sheet Trademark Filing PDF from the ticket instead of typing it manually.",
                "",
                "WHERE",
                "Trademarks → open a trademark → Instruction Sheet (action bar).",
                "Or open: /trademarks/trademarkstkts/{id}/instruction-sheet",
                "",
                "WHAT YOU DO",
                "1) Open the trademark ticket.",
                "2) Click Instruction Sheet.",
                "3) Confirm/edit TM description, priority claim, applicant address, and goods/services per class.",
                "4) Click Download Instruction Sheet PDF.",
                "",
                "WHAT DOES NOT CHANGE",
                "Approval workflow, renewals, reports, and existing trademark data stay the same.",
                "Address / priority / goods are entered at export time (not stored on the ticket yet).",
            ]),
            'module_label' => ['TradeMarks'],
            'requires_acknowledgement' => true,
            'is_published' => true,
            'published_at' => now(),
            'created_by' => null,
        ]);
    }
}
