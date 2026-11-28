<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The guide excludes Fridays for marriage leave only: every other leave type counts calendar days
 * (Fridays and official holidays inside the request are counted). Also refreshes the annual leave
 * description, unless HR has already changed it.
 */
return new class extends Migration
{
    private const OLD_EN = 'Accrues monthly from the hire date: 1.25 days (first year / uninsured), 1.75 days (insured for a full year), 2.5 days (10 years of service or age 50+). Includes the 7 casual days.';
    private const OLD_AR = 'تُستحق شهرياً من تاريخ التعيين: 1.25 يوم (السنة الأولى / غير مؤمن عليه)، 1.75 يوم (بعد سنة تأمين)، 2.5 يوم (10 سنوات خدمة أو سن 50). شاملة 7 أيام عارضة.';
    private const NEW_EN = 'Earned month by month from the start of service: 1.25 days (first year of work), 1.75 days (after the first year, or insured for a full year before joining), 2.5 days (10 years of service or age 50+). Calendar days. Includes the 7 casual days.';
    private const NEW_AR = 'تُستحق شهراً بشهر من بداية الخدمة: 1.25 يوم (السنة الأولى)، 1.75 يوم (بعد السنة الأولى، أو لمن كان مؤمناً عليه سنة قبل التعيين)، 2.5 يوم (10 سنوات خدمة أو سن 50). بالأيام التقويمية. شاملة 7 أيام عارضة.';

    public function up(): void
    {
        if (! Schema::hasTable('hr_leave_types')) {
            return;
        }

        DB::table('hr_leave_types')->where('code', '!=', 'marriage_leave')->update(['day_count' => 'calendar']);
        DB::table('hr_leave_types')->where('code', 'marriage_leave')->update(['day_count' => 'working']);

        DB::table('hr_leave_types')->where('code', 'vacation')->where('description_en', self::OLD_EN)
            ->update(['description_en' => self::NEW_EN]);
        DB::table('hr_leave_types')->where('code', 'vacation')->where('description_ar', self::OLD_AR)
            ->update(['description_ar' => self::NEW_AR]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('hr_leave_types')) {
            return;
        }

        // Previous seed values: calendar for maternity, Hajj and military leave, working days for the rest.
        DB::table('hr_leave_types')->whereNotIn('code', ['maternity_leave', 'hajj_leave', 'military_leave'])->update(['day_count' => 'working']);
    }
};
