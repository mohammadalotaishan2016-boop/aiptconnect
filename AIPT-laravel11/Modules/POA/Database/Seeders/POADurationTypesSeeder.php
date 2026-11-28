<?php

namespace Modules\POA\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\POA\Entities\POADurationType;

class POADurationTypesSeeder extends Seeder
{
    public function run(): void
    {
        $durations = [
            [
                'code' => 'immediate',
                'label_en' => 'Effective immediately upon signature',
                'label_ar' => 'ساري فور التوقيع',
                'text_en' => 'This POA shall become effective immediately upon its signature.',
                'text_ar' => 'تصبح هذه الوكالة الشرعية سارية المفعول فور توقيعها.',
                'requires_years' => false,
                'sort_order' => 1,
            ],
            [
                'code' => 'indefinite',
                'label_en' => 'Effective immediately for indefinite period',
                'label_ar' => 'ساري فور التوقيع لمدة غير محددة',
                'text_en' => 'This POA shall become effective immediately upon its signature for indefinite period.',
                'text_ar' => 'يصبح هذا التوكيل ساري المفعول فور توقيعه لمدة غير محددة.',
                'requires_years' => false,
                'sort_order' => 2,
            ],
            [
                'code' => 'fixed_years',
                'label_en' => 'Effective immediately for a fixed number of years',
                'label_ar' => 'ساري فور التوقيع لعدد محدد من السنوات',
                'text_en' => 'This POA shall become effective immediately upon its signature for {years} Years.',
                'text_ar' => 'يصبح هذا التوكيل ساري المفعول فور توقيعه لمدة {years} سنة/سنوات.',
                'requires_years' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($durations as $duration) {
            POADurationType::updateOrCreate(['code' => $duration['code']], $duration);
        }
    }
}
