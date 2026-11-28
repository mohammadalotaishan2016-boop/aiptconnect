<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sick leave pay per request: first month full pay, second month half pay, then unpaid
 * (config hr.business_rules.leave.sick_pay). Refreshes the sick leave description, unless HR has changed it.
 */
return new class extends Migration
{
    private const OLD_EN = 'Per the approved medical report and the applicable compensation rate.';
    private const OLD_AR = 'حسب التقرير الطبي، وتخضع لتقرير الجهة الطبية المعتمدة ونسبة التعويض المقررة.';
    private const NEW_EN = 'Per the approved medical report. Pay per request: first month full pay (company), second month half pay, from the third month unpaid (employee).';
    private const NEW_AR = 'حسب التقرير الطبي المعتمد. الأجر لكل طلب: الشهر الأول بأجر كامل (على الشركة)، الشهر الثاني نصف الأجر، ومن الشهر الثالث بدون أجر (على الموظف).';

    public function up(): void
    {
        $this->swap(self::OLD_EN, self::NEW_EN, self::OLD_AR, self::NEW_AR);
    }

    public function down(): void
    {
        $this->swap(self::NEW_EN, self::OLD_EN, self::NEW_AR, self::OLD_AR);
    }

    private function swap(string $fromEn, string $toEn, string $fromAr, string $toAr): void
    {
        if (! Schema::hasTable('hr_leave_types')) {
            return;
        }

        DB::table('hr_leave_types')->where('code', 'sick_leave')->where('description_en', $fromEn)->update(['description_en' => $toEn]);
        DB::table('hr_leave_types')->where('code', 'sick_leave')->where('description_ar', $fromAr)->update(['description_ar' => $toAr]);
    }
};
