<?php

namespace Modules\POA\Services;

use Illuminate\Support\Facades\DB;
use Modules\POA\Entities\POAAgent;

/**
 * Country-specific appointment blocks for Legalized POA (توكيل مصدق).
 * Body clauses stay shared; only the "Have appointed" block and Arabic country label change.
 */
class POALegalizedCountryProfile
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function definitions(): array
    {
        return [
            'SA' => [
                'match' => ['Saudi Arabia', 'Saudi', 'KSA'],
                'country_ar' => 'المملكة العربية السعودية',
                'agent_codes' => ['alotaishan', 'aipt_patent_sa', 'aipt_tm_sa'],
                'lines_en' => [
                    'Atty. Mohammad Saleh Alotaishan – Saudi nationality - civil record No. 1005593569',
                    'AIPT for Patent Registration (SPC)',
                    'AIPT for Trademarks Registration',
                ],
                'lines_ar' => [
                    'المحامي محمد بن صالح العطيشان – سعودي الجنسية – بموجب سجل مدني رقم/ 1005593569',
                    'شركة ايابيت لتسجيل براءة الاختراعات (شركة شخص واحد)',
                    'شركة إيه آي بي تي فور تريد ماركس ريجستريشن',
                ],
                'address_en' => 'P.O. Box 341774, Riyadh 11333, Saudi Arabia',
                'address_ar' => 'ص.ب 341774 الرياض 11333 المملكة العربية السعودية',
            ],
            'BH' => [
                'match' => ['Bahrain', 'Kingdom of Bahrain'],
                'country_ar' => 'مملكة البحرين',
                'agent_codes' => ['aipt_ip_bh', 'alotaishan'],
                'lines_en' => [
                    'AIP&T INTELLECTUAL PROPERTY W.L.L (Bahraini Company)',
                    'Mohammad Saleh Alotaishan',
                ],
                'lines_ar' => [
                    'إيه آي بي و تي للملكية الفكرية ذ.م.م (شركة بحرينية)',
                    'محمد بن صالح العطيشان',
                ],
                'address_en' => 'P.O Box: 20310 Manama, kingdom of Bahrain',
                'address_ar' => 'ص. ب.: 20310 المنامة، مملكة البحرين',
            ],
            'KW' => [
                'match' => ['Kuwait', 'State of Kuwait'],
                'country_ar' => 'الكويت',
                'agent_codes' => ['aipt_tm_kw', 'alotaishan'],
                'lines_en' => [
                    'AIPT for Trademarks Registration Agents (SPC)',
                    'Mohammad Saleh Alotaishan',
                ],
                'lines_ar' => [
                    'شركه ايه اي بي تي لوكلاء تسجيل العلامات التجارية (شركة الشخص الواحد)',
                    'محمد بن صالح العطيشان',
                ],
                'address_en' => 'Building No. 58, Salah Aldin Street, Office 3, Plot 6 - Jibla, Kuwait',
                'address_ar' => 'مبنى رقم 58، شارع صلاح الدين، مكتب 3، القطعه 6 -القبلة، الكويت',
            ],
            'AE' => [
                'match' => ['United Arab Emirates', 'UAE', 'Emirates'],
                'country_ar' => 'الإمارات العربية المتحدة',
                'agent_codes' => ['alotaishan', 'aipt_ip_ae'],
                'lines_en' => [
                    'Atty. Mohammad Saleh Alotaishan',
                    'AIPT Intellectual Property Rights Management',
                ],
                'lines_ar' => [
                    'المحامي / محمد بن صالح العطيشان',
                    'آيه أي بي تي لإدارة الحقوق والملكيات الفكرية',
                ],
                'address_en' => 'P.O Box: 22065 Dubai – UAE',
                'address_ar' => 'ص.ب : 22065 دبي - الامارات العربية المتحدة',
            ],
            'QA' => [
                'match' => ['Qatar', 'State of Qatar'],
                'country_ar' => 'قطر',
                'agent_codes' => ['alotaishan', 'aipt_patent_tm_qa'],
                'lines_en' => [
                    'Mohammad Saleh Alotaishan – civil record No. 1005593569',
                    'A I P and T Company for Patent and Trademark Registration',
                ],
                'lines_ar' => [
                    'محـمـد بـن صالـح العطـيشـان – بموجـب سجـل مدني رقم/ 1005593569',
                    'ايه أي بي اند تي لتسجيل براءات الاختراع والعلامات التجارية',
                ],
                'address_en' => 'Office No. 1/4, Building No. 260, Umm Al Dome Street 790, Muaither 53, Doha, Qatar',
                'address_ar' => 'مكتب رقم 1/4، مبنى رقم 260، شارع أم الدوم 790، منطقة معيذر 53، الدوحة، قطر',
            ],
            'OM' => [
                'match' => ['Oman', 'Sultanate of Oman'],
                'country_ar' => 'سلطنة عمان',
                'agent_codes' => ['alotaishan'],
                'lines_en' => [
                    'Atty. Mohammad Saleh Alotaishan civil record No. 1005593569',
                ],
                'lines_ar' => [
                    'المحامي محمد بن صالح العطيشان – سعودي الجنسية – بموجب سجل مدني رقم/ 1005593569',
                ],
                'address_en' => 'P.O. Box 341774, Riyadh 11333, Saudi Arabia',
                'address_ar' => 'ص.ب 341774 الرياض 11333 المملكة العربية السعودية',
            ],
            'EG' => [
                'match' => ['Egypt', 'Arab Republic of Egypt'],
                'country_ar' => 'مصر',
                'agent_codes' => ['aipt_egypt', 'alotaishan'],
                'lines_en' => [
                    'AIP&T Egypt LLC',
                    'Mohammad Saleh Alotaishan',
                ],
                'lines_ar' => [
                    'شركة ايه أي بي اند تي المصرية',
                    'محمد بن صالح العطيشان',
                ],
                'address_en' => 'Office Nos. 3 & 4, 2nd Floor, Building No. 2, Ibrahim Nawar St., Off Ahmed Fakhry St., 6th Zone, Nasr City, Cairo, Egypt.',
                'address_ar' => 'مكتب رقم 3 و 4، الدور الثاني، مبنى رقم 2، شارع إبراهيم نوار، متفرع من ش أحمد فخري، المنطقة السادسة، مدينة نصر، القاهرة، مصر.',
            ],
        ];
    }

    public function resolve(?int $countryId): ?array
    {
        if (! $countryId) {
            return null;
        }

        $country = DB::table('countries')->where('id', $countryId)->first(['id', 'country_name', 'code']);
        if (! $country) {
            return null;
        }

        foreach ($this->definitions() as $iso => $definition) {
            $codeMatch = strtoupper((string) ($country->code ?? '')) === $iso;
            $nameMatch = false;
            foreach ($definition['match'] as $needle) {
                if (stripos((string) $country->country_name, $needle) !== false) {
                    $nameMatch = true;
                    break;
                }
            }

            if ($codeMatch || $nameMatch) {
                return $definition + [
                    'iso' => $iso,
                    'country_id' => (int) $country->id,
                    'country_en' => $country->country_name,
                ];
            }
        }

        return null;
    }

    public function formatAgentsBlock(array $profile, string $locale): string
    {
        $lines = $locale === 'ar' ? ($profile['lines_ar'] ?? []) : ($profile['lines_en'] ?? []);
        $address = $locale === 'ar' ? ($profile['address_ar'] ?? '') : ($profile['address_en'] ?? '');
        $joiner = $locale === 'ar' ? "\nو/أو\n" : "\nand/or\n";
        $addressLabel = $locale === 'ar' ? 'بالعنوان: ' : 'Address: ';

        $block = implode($joiner, $lines);

        if ($address !== '') {
            $block .= "\n" . $addressLabel . $address;
        }

        return $block;
    }

    /**
     * @return array<int>
     */
    public function agentIds(array $profile): array
    {
        $codes = $profile['agent_codes'] ?? [];
        if ($codes === []) {
            return [];
        }

        $agents = POAAgent::query()
            ->whereIn('code', $codes)
            ->get(['id', 'code'])
            ->keyBy('code');

        $ids = [];
        foreach ($codes as $code) {
            if (isset($agents[$code])) {
                $ids[] = (int) $agents[$code]->id;
            }
        }

        return $ids;
    }

    /**
     * Wizard appointment payload for a country (agents + preview text).
     *
     * @return array{agent_ids: array<int>, lines_en: array<int, string>, address_en: string, country_en: string, appointment_text: string}|null
     */
    public function wizardPayloadForCountryId(?int $countryId): ?array
    {
        if (! $countryId) {
            return null;
        }

        $profile = $this->resolve($countryId);
        if (! $profile) {
            return null;
        }

        $lines = $profile['lines_en'] ?? [];
        $address = $profile['address_en'] ?? '';
        $text = implode("\nand/or\n", $lines);
        if ($address !== '') {
            $text .= "\nAddress: ".$address;
        }

        return [
            'agent_ids' => $this->agentIds($profile),
            'lines_en' => $lines,
            'address_en' => $address,
            'country_en' => $profile['country_en'] ?? '',
            'appointment_text' => $text,
        ];
    }

    /**
     * Country ID => default agent IDs for wizard auto-select.
     *
     * @return array<int, array<int>>
     */
    public function wizardDefaults(): array
    {
        $map = [];
        foreach ($this->wizardProfiles() as $countryId => $profile) {
            $map[$countryId] = $profile['agent_ids'];
        }

        return $map;
    }

    /**
     * Full wizard payload: country_id => agents + appointment preview lines.
     *
     * @return array<int, array{agent_ids: array<int>, lines_en: array<int, string>, address_en: string, country_en: string, appointment_text: string}>
     */
    public function wizardProfiles(): array
    {
        $map = [];
        $countries = DB::table('countries')->whereNull('deleted_at')->get(['id', 'country_name', 'code']);

        foreach ($countries as $country) {
            $payload = $this->wizardPayloadForCountryId((int) $country->id);
            if (! $payload) {
                continue;
            }

            $map[(int) $country->id] = $payload;
        }

        return $map;
    }
}
