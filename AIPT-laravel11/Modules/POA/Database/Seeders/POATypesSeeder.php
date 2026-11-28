<?php

namespace Modules\POA\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\POA\Entities\POAType;

class POATypesSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'signed', 'name_en' => 'Signed POA', 'name_ar' => 'توكيل موقع', 'sort_order' => 1],
            ['code' => 'legalized', 'name_en' => 'Legalized POA', 'name_ar' => 'توكيل مصدق', 'sort_order' => 2],
            ['code' => 'draft', 'name_en' => 'Draft POA', 'name_ar' => 'مسودة توكيل', 'sort_order' => 3],
        ];

        foreach ($types as $type) {
            POAType::updateOrCreate(['code' => $type['code']], $type + ['is_active' => true]);
        }
    }
}
