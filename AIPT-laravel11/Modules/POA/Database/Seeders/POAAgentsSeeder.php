<?php

namespace Modules\POA\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\POA\Entities\POAAgent;

class POAAgentsSeeder extends Seeder
{
    public function run(): void
    {
        $countryId = function (string ...$needles): ?int {
            $query = DB::table('countries')->whereNull('deleted_at');
            $query->where(function ($q) use ($needles) {
                foreach ($needles as $needle) {
                    $q->orWhere('country_name', 'like', '%' . $needle . '%');
                }
            });

            return $query->value('id');
        };

        $saudiId = $countryId('Saudi');
        $uaeId = $countryId('United Arab Emirates', 'UAE', 'Emirates');
        $kuwaitId = $countryId('Kuwait');
        $bahrainId = $countryId('Bahrain');
        $egyptId = $countryId('Egypt');
        $qatarId = $countryId('Qatar');

        $agents = [
            [
                'code' => 'alotaishan',
                'name_en' => 'Atty. Mohammad Saleh Alotaishan',
                'name_ar' => 'المحامي محمد بن صالح العطيشان',
                'company_type_en' => null,
                'company_type_ar' => null,
                'address_en' => 'P.O. Box 341774, Riyadh 11333, Saudi Arabia',
                'address_ar' => 'ص.ب 341774 الرياض 11333 المملكة العربية السعودية',
                'civil_record_no' => '1005593569',
                'country_id' => $saudiId,
                'sort_order' => 1,
            ],
            [
                'code' => 'aipt_patent_sa',
                'name_en' => 'AIPT for Patent Registration (SPC)',
                'name_ar' => 'شركة ايابيت لتسجيل براءة الاختراعات (شركة شخص واحد)',
                'company_type_en' => 'Saudi Company',
                'company_type_ar' => 'شركة سعودية',
                'address_en' => 'P.O. Box 341774, Riyadh 11333, Saudi Arabia',
                'address_ar' => 'ص.ب 341774 الرياض 11333 المملكة العربية السعودية',
                'civil_record_no' => null,
                'country_id' => $saudiId,
                'sort_order' => 2,
            ],
            [
                'code' => 'aipt_tm_sa',
                'name_en' => 'AIPT for Trademarks Registration',
                'name_ar' => 'شركة إيه آي بي تي فور تريد ماركس ريجستريشن',
                'company_type_en' => 'Saudi Company',
                'company_type_ar' => 'شركة سعودية',
                'address_en' => 'P.O. Box 341774, Riyadh 11333, Saudi Arabia',
                'address_ar' => 'ص.ب 341774 الرياض 11333 المملكة العربية السعودية',
                'civil_record_no' => null,
                'country_id' => $saudiId,
                'sort_order' => 3,
            ],
            [
                'code' => 'aipt_ip_bh',
                'name_en' => 'AIP&T INTELLECTUAL PROPERTY W.L.L',
                'name_ar' => 'إيه آي بي و تي للملكية الفكرية ذ.م.م',
                'company_type_en' => 'Bahraini Company',
                'company_type_ar' => 'شركة بحرينية',
                'address_en' => 'P.O Box: 20310 Manama, kingdom of Bahrain',
                'address_ar' => 'ص. ب.: 20310 المنامة، مملكة البحرين',
                'civil_record_no' => null,
                'country_id' => $bahrainId,
                'sort_order' => 4,
            ],
            [
                'code' => 'aipt_tm_kw',
                'name_en' => 'AIPT for Trademarks Registration Agents (SPC)',
                'name_ar' => 'شركه ايه اي بي تي لوكلاء تسجيل العلامات التجارية (شركة الشخص الواحد)',
                'company_type_en' => 'Kuwaiti Company',
                'company_type_ar' => 'شركة كويتية',
                'address_en' => 'Building No. 58, Salah Aldin Street, Office 3, Plot 6 - Jibla, Kuwait',
                'address_ar' => 'مبنى رقم 58، شارع صلاح الدين، مكتب 3، القطعه 6 -القبلة، الكويت',
                'civil_record_no' => null,
                'country_id' => $kuwaitId,
                'sort_order' => 5,
            ],
            [
                'code' => 'aipt_ip_ae',
                'name_en' => 'AIPT Intellectual Property Rights Management',
                'name_ar' => 'آيه أي بي تي لإدارة الحقوق والملكيات الفكرية',
                'company_type_en' => 'UAE company',
                'company_type_ar' => 'شركة إماراتية',
                'address_en' => 'P.O Box: 22065 Dubai – UAE',
                'address_ar' => 'ص.ب : 22065 دبي - الامارات العربية المتحدة',
                'civil_record_no' => null,
                'country_id' => $uaeId,
                'sort_order' => 6,
            ],
            [
                'code' => 'aipt_patent_tm_qa',
                'name_en' => 'A I P and T Company for Patent and Trademark Registration',
                'name_ar' => 'ايه أي بي اند تي لتسجيل براءات الاختراع والعلامات التجارية',
                'company_type_en' => 'Qatari Company',
                'company_type_ar' => 'شركة قطرية',
                'address_en' => 'Office No. 1/4, Building No. 260, Umm Al Dome Street 790, Muaither 53, Doha, Qatar',
                'address_ar' => 'مكتب رقم 1/4، مبنى رقم 260، شارع أم الدوم 790، منطقة معيذر 53، الدوحة، قطر',
                'civil_record_no' => null,
                'country_id' => $qatarId,
                'sort_order' => 7,
            ],
            [
                'code' => 'aipt_egypt',
                'name_en' => 'AIP&T Egypt LLC',
                'name_ar' => 'شركة ايه أي بي اند تي المصرية',
                'company_type_en' => 'Egyptian company',
                'company_type_ar' => 'شركة مصرية',
                'address_en' => 'Office Nos. 3 & 4, 2nd Floor, Building No. 2, Ibrahim Nawar St., Off Ahmed Fakhry St., 6th Zone, Nasr City, Cairo, Egypt.',
                'address_ar' => 'مكتب رقم 3 و 4، الدور الثاني، مبنى رقم 2، شارع إبراهيم نوار، متفرع من ش أحمد فخري، المنطقة السادسة، مدينة نصر، القاهرة، مصر.',
                'civil_record_no' => null,
                'country_id' => $egyptId,
                'sort_order' => 8,
            ],
            [
                'code' => 'ahmed_hammam',
                'name_en' => 'Ahmed Hammam Hasan Mohammad',
                'name_ar' => 'أحمد همام حسن محمد',
                'company_type_en' => null,
                'company_type_ar' => null,
                'address_en' => 'Office Nos. 3 & 4, 2nd Floor, Building No. 2, Ibrahim Nawar St., Off Ahmed Fakhry St., 6th Zone, Nasr City, Cairo, Egypt.',
                'address_ar' => 'مكتب رقم 3 و 4، الدور الثاني، مبنى رقم 2، شارع إبراهيم نوار، متفرع من ش أحمد فخري، المنطقة السادسة، مدينة نصر، القاهرة، مصر.',
                'civil_record_no' => null,
                'country_id' => $egyptId,
                'sort_order' => 9,
            ],
        ];

        foreach ($agents as $agent) {
            POAAgent::updateOrCreate(
                ['code' => $agent['code']],
                $agent + ['is_active' => true]
            );
        }

        // Deactivate legacy rows that were seeded without codes / old names
        POAAgent::query()
            ->whereNull('code')
            ->update(['is_active' => false]);
    }
}
