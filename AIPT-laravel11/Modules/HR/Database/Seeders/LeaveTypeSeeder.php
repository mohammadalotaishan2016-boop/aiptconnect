<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Leave types from the company "Leave Types & Allowance Guide".
 * Inserts missing codes only, so it is safe to re-run and never overwrites a type HR has edited.
 */
class LeaveTypeSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        foreach (self::types() as $order => $type) {
            $row = array_merge(self::DEFAULTS, $type, ['sort_order' => ($order + 1) * 10]);

            if (DB::table('hr_leave_types')->where('code', $row['code'])->exists()) {
                continue;
            }

            DB::table('hr_leave_types')->insert($row + ['created_at' => $now, 'updated_at' => $now]);
        }
    }

    private const DEFAULTS = [
        'category' => 'standard',
        'balance_mode' => 'none',
        'yearly_cap' => null,
        'max_per_request' => null,
        'max_per_request_unit' => 'days',
        'day_count' => 'calendar', // the guide excludes Fridays for marriage leave only
        'is_paid' => true,
        'requires_attachment' => false,
        'once_per_service' => false,
        'min_service_years' => null,
        'gender' => null,
        'description_en' => null,
        'description_ar' => null,
        'is_active' => true,
    ];

    public static function types(): array
    {
        return [
            // 1. Standard & Annual
            [
                'code' => 'vacation',
                'name_en' => 'Annual Leave',
                'name_ar' => 'إجازة سنوية',
                'balance_mode' => 'annual',
                'description_en' => 'Earned month by month from the start of service: 1.25 days (first year of work), 1.75 days (after the first year, or insured for a full year before joining), 2.5 days (10 years of service or age 50+). Calendar days. Includes the 7 casual days.',
                'description_ar' => 'تُستحق شهراً بشهر من بداية الخدمة: 1.25 يوم (السنة الأولى)، 1.75 يوم (بعد السنة الأولى، أو لمن كان مؤمناً عليه سنة قبل التعيين)، 2.5 يوم (10 سنوات خدمة أو سن 50). بالأيام التقويمية. شاملة 7 أيام عارضة.',
            ],
            [
                'code' => 'casual_leave',
                'name_en' => 'Casual Leave',
                'name_ar' => 'إجازة عارضة',
                'balance_mode' => 'annual_deduct',
                'yearly_cap' => 7,
                'description_en' => 'Deducted from the annual leave balance and used for emergencies.',
                'description_ar' => 'تُقتطع من إجمالي رصيد الإجازة السنوية وتُستخدم للحالات الطارئة.',
            ],
            // 2. Family & Personal Event
            [
                'code' => 'marriage_leave',
                'name_en' => 'Marriage Leave',
                'name_ar' => 'إجازة زواج',
                'category' => 'family',
                'max_per_request' => 6,
                'day_count' => 'working',
                'description_en' => 'Fully paid, granted on marriage. 6 days excluding Fridays.',
                'description_ar' => 'إجازة مدفوعة الأجر بالكامل تُمنح عند الزواج. 6 أيام غير شامل الجمعة.',
            ],
            [
                'code' => 'maternity_leave',
                'name_en' => 'Maternity Leave',
                'name_ar' => 'إجازة وضع / أمومة',
                'category' => 'family',
                'max_per_request' => 4,
                'max_per_request_unit' => 'months',
                'day_count' => 'calendar',
                'gender' => 'female',
                'description_en' => 'Fully paid for female employees on childbirth. 4 consecutive months.',
                'description_ar' => 'إجازة مدفوعة الأجر بالكامل للعاملات عند الولادة. 4 أشهر متصلة.',
            ],
            [
                'code' => 'paternity_leave',
                'name_en' => 'Paternity Leave',
                'name_ar' => 'إجازة أبوة',
                'category' => 'family',
                'max_per_request' => 1,
                'gender' => 'male',
                'description_en' => 'Granted to the father on the birth of his child.',
                'description_ar' => 'تُمنح للأب عند ولادة طفله.',
            ],
            [
                'code' => 'bereavement_leave',
                'name_en' => 'Death Leave (1st Degree)',
                'name_ar' => 'إجازة حداد (أقارب الدرجة الأولى)',
                'category' => 'family',
                'max_per_request' => 3,
                'description_en' => 'On the death of a first-degree relative (parents, spouse, children).',
                'description_ar' => 'عند وفاة أحد أقارب الدرجة الأولى (الوالدين، الزوج/الزوجة، الأبناء).',
            ],
            [
                'code' => 'hajj_leave',
                'name_en' => 'Hajj Leave',
                'name_ar' => 'إجازة حج',
                'category' => 'family',
                'max_per_request' => 30,
                'day_count' => 'calendar',
                'once_per_service' => true,
                'min_service_years' => 5,
                'description_en' => 'One month (30 days), once during the whole service, after 5 years of work.',
                'description_ar' => 'شهر واحد (30 يوماً) تُمنح لمرة واحدة طوال مدة الخدمة بعد مرور 5 سنوات بالعمل.',
            ],
            [
                'code' => 'umrah_leave',
                'name_en' => 'Umrah Leave',
                'name_ar' => 'إجازة عمرة',
                'category' => 'family',
                'description_en' => 'Per internal regulations; coordinated with the work schedule.',
                'description_ar' => 'حسب اللائحة الداخلية، وتُنسق وفق نظام العمل والطلبات المقدمة.',
            ],
            // 3. Medical & Health
            [
                'code' => 'sick_leave',
                'name_en' => 'Sick Leave',
                'name_ar' => 'إجازة مرضية',
                'category' => 'medical',
                'requires_attachment' => true,
                'description_en' => 'Per the approved medical report. Pay per request: first month full pay (company), second month half pay, from the third month unpaid (employee).',
                'description_ar' => 'حسب التقرير الطبي المعتمد. الأجر لكل طلب: الشهر الأول بأجر كامل (على الشركة)، الشهر الثاني نصف الأجر، ومن الشهر الثالث بدون أجر (على الموظف).',
            ],
            [
                'code' => 'quarantine_leave',
                'name_en' => 'Quarantine Leave',
                'name_ar' => 'إجازة حجر صحي',
                'category' => 'medical',
                'requires_attachment' => true,
                'description_en' => 'Per medical recommendation, after contact with a contagious disease.',
                'description_ar' => 'حسب التوصية الطبية، عند مخالطة مريض بمرض معدٍ لحماية بيئة العمل.',
            ],
            // 4. Academic & Military
            [
                'code' => 'study_leave',
                'name_en' => 'Study Leave',
                'name_ar' => 'إجازة دراسية',
                'category' => 'academic',
                'requires_attachment' => true,
                'description_en' => 'Fully paid to sit approved exams; the exam schedule must be attached.',
                'description_ar' => 'بأجر كامل لأداء الامتحانات المعتمدة بشرط تقديم جدول الامتحانات.',
            ],
            [
                'code' => 'military_leave',
                'name_en' => 'Military Service Leave',
                'name_ar' => 'إجازة تجنيد',
                'category' => 'academic',
                'day_count' => 'calendar',
                'description_en' => 'For the length of the service; the job is kept during military service.',
                'description_ar' => 'حسب مدة الخدمة، وتُحفظ فيها وظيفة الموظف خلال فترة أدائه الخدمة العسكرية.',
            ],
            // 5. Administrative & Special
            [
                'code' => 'compensatory_leave',
                'name_en' => 'Compensatory Leave (Comp-Off)',
                'name_ar' => 'إجازة تعويضية (بدل راحة)',
                'category' => 'administrative',
                'balance_mode' => 'granted',
                'description_en' => 'Day for day, for working on a weekly or official holiday. HR grants the days in Leave Balances.',
                'description_ar' => 'يوم مقابل يوم، تعويضاً عن العمل في أيام العطلات الأسبوعية أو الرسمية. يضيف HR الرصيد من شاشة أرصدة الإجازات.',
            ],
            [
                'code' => 'unpaid_leave',
                'name_en' => 'Unpaid Leave',
                'name_ar' => 'إجازة بدون أجر',
                'category' => 'administrative',
                'is_paid' => false,
                'description_en' => 'As agreed between the employee and management when needed.',
                'description_ar' => 'حسب الاتفاق بين الموظف وإدارة الشركة عند الحاجة.',
            ],
            // Legacy types: kept so old requests still show a name, but no longer offered.
            ['code' => 'personal_leave', 'name_en' => 'Personal Leave', 'name_ar' => 'إجازة شخصية', 'is_active' => false],
            ['code' => 'jury_duty', 'name_en' => 'Jury Duty', 'name_ar' => 'استدعاء قضائي', 'is_active' => false],
            ['code' => 'other', 'name_en' => 'Other', 'name_ar' => 'أخرى', 'is_active' => false],
        ];
    }
}
