<?php

namespace Modules\POA\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\POA\Entities\POALegalPower;

class POALegalPowersSeeder extends Seeder
{
    public function run(): void
    {
        // Exact GCC Legalized court wording (punctuation added at compose time).
        $powers = [
            [
                'code' => 'receive_register_file',
                'label_en' => 'Receive, register, amend, fill sign, any form or documents, to execute all procedures and requirements regarding this POA',
                'label_ar' => 'إستلام وتسجيل وتعديل وتعبئة وتوقيع أي ورقة أو نموذج أو مستند وتنفيذ جميع الإجراءات والمتطلبات المتعلقة بموضوع هذه الوكالة',
                'sort_order' => 1,
            ],
            [
                'code' => 'protect_rights',
                'label_en' => 'Defend our rights against Claims, Oppositions and legal actions',
                'label_ar' => 'الدفاع عن حقوقنا ضد الدعاوى والإعتراضات والإجراءات القانونية',
                'sort_order' => 2,
            ],
            [
                'code' => 'file_claims_appeals',
                'label_en' => 'File claims, Appeals, Opposition, Commercial Fraud Complaints, Complaints',
                'label_ar' => 'إيداع الدعاوى والتظلمات والإعتراضات وشكاوي الغش التجاري والشكاوي',
                'sort_order' => 3,
            ],
            [
                'code' => 'represent_disputes',
                'label_en' => 'Representing us in any disputes or conflicts before the Commercial Court and the Administrative Court and any judicial or administrative authorities in all their degrees',
                'label_ar' => 'تمثيلنا في أي  نزاعات أو خلافات متعلقة بموضوع هذه الوكالة أمام المحكمة التجارية والمحكمة الإدارية وجميع الجهات القضائية والإدارية بكافة درجاتها',
                'sort_order' => 4,
            ],
        ];

        foreach ($powers as $power) {
            POALegalPower::updateOrCreate(
                ['code' => $power['code']],
                $power + ['is_active' => true]
            );
        }

        // Legacy power no longer used in legalized GCC text
        POALegalPower::where('code', 'execute_procedures')->update(['is_active' => false]);
    }
}
