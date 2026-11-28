<?php

namespace Modules\POA\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\POA\Entities\POASubjectMatter;

class POASubjectMattersSeeder extends Seeder
{
    public function run(): void
    {
        $subjects = [
            ['code' => 'trademarks', 'label_en' => 'Trademarks', 'label_ar' => 'العلامات التجارية', 'sort_order' => 1],
            ['code' => 'patents', 'label_en' => 'Patents', 'label_ar' => 'براءات الإختراع', 'sort_order' => 2],
            ['code' => 'industrial_designs', 'label_en' => 'Industrial Designs', 'label_ar' => 'النماذج الصناعية', 'sort_order' => 3],
            ['code' => 'intellectual_works', 'label_en' => 'Intellectual works', 'label_ar' => 'المصنفات الفكرية', 'sort_order' => 4],
            ['code' => 'copyrights', 'label_en' => 'Copyrights', 'label_ar' => 'حقوق الطبع والتأليف', 'sort_order' => 5],
            ['code' => 'concessions', 'label_en' => 'Concessions', 'label_ar' => 'الإمتيازات', 'sort_order' => 6],
        ];

        foreach ($subjects as $subject) {
            POASubjectMatter::updateOrCreate(['code' => $subject['code']], $subject + ['is_active' => true]);
        }
    }
}
