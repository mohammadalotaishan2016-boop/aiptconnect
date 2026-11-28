<?php

namespace Modules\POA\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\POA\Entities\POAAction;

class POAActionsSeeder extends Seeder
{
    public function run(): void
    {
        $actions = [
            ['code' => 'registration', 'label_en' => 'Registration', 'label_ar' => 'التسجيل', 'sort_order' => 1],
            ['code' => 'renewal', 'label_en' => 'Renewal', 'label_ar' => 'التجديد', 'sort_order' => 2],
            ['code' => 'change_name', 'label_en' => 'Change of Name', 'label_ar' => 'تعديل إسم المالك', 'sort_order' => 3],
            ['code' => 'change_address', 'label_en' => 'Change of Address', 'label_ar' => 'تعديل عنوان المالك', 'sort_order' => 4],
            ['code' => 'change_name_address', 'label_en' => 'Change of Name and Address', 'label_ar' => 'تعديل إسم وعنوان المالك', 'sort_order' => 5],
            ['code' => 'assignment', 'label_en' => 'Assignment', 'label_ar' => 'نقل الملكية', 'sort_order' => 6],
            ['code' => 'licensing', 'label_en' => 'Licensing', 'label_ar' => 'ترخيص الاستخدام', 'sort_order' => 7],
            ['code' => 'licensing_cancellation', 'label_en' => 'De-Licensing', 'label_ar' => 'الغاء ترخيص الاستخدام', 'sort_order' => 8],
            ['code' => 'goods_limitation', 'label_en' => 'Goods Limitation', 'label_ar' => 'قصر المنتجات', 'sort_order' => 9],
            ['code' => 'goods_cancellation', 'label_en' => 'Goods Cancellation', 'label_ar' => 'شطب المنتجات', 'sort_order' => 10],
            ['code' => 'logo_amendment', 'label_en' => 'Logo Amendment', 'label_ar' => 'تعديل الصورة', 'sort_order' => 11],
            ['code' => 'cancellation', 'label_en' => 'Cancellation', 'label_ar' => 'الشطب', 'sort_order' => 12],
            ['code' => 'customs_registration', 'label_en' => 'Customs Registration', 'label_ar' => 'التسجيل بالجمارك', 'sort_order' => 13],
            ['code' => 'protection', 'label_en' => 'Protection', 'label_ar' => 'الحماية', 'sort_order' => 14],
        ];

        foreach ($actions as $action) {
            POAAction::updateOrCreate(['code' => $action['code']], $action + ['is_active' => true]);
        }
    }
}
