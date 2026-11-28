<?php

namespace Modules\TradeMarks\Support;

/**
 * Fixed layout of the trademark statistics workbook.
 *
 * Regions and column order follow the "General Statistic of Trademark - 2026" sheet.
 * Countries are referenced by `countries.id`; a country that appears twice in the
 * source sheet (MY, SO, AL, ARIPO, Morocco) is listed once, and source labels with
 * no matching country (OE, MO, CE, UR) are omitted.
 */
class TrademarkStatisticsLayout
{
    public const REGION_LOCAL = 'local';
    public const REGION_INTERNATIONAL = 'international';
    public const REGION_AFRICA = 'africa';
    public const REGION_OTHER = 'other';

    public const GROUP_FILING = 'filing';
    public const GROUP_RENEWAL = 'renewal';
    public const GROUP_OTHER = 'other';
    public const GROUP_ALL = 'all';

    public const PROCEDURE_FILING_NAME = 'TM - Application';
    public const PROCEDURE_RENEWAL_NAME = 'TM - Renewal';

    public const MIN_YEAR = 1990;

    /** Renewal Dates run years ahead (the next expiry), so later years must stay selectable. */
    public const FUTURE_YEARS = 15;

    /** Renewals and other procedures are counted on the Status Date of the change to this status. */
    public const FILED_STATUS_NAME = 'Filed';

    public const MONTHS = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
    ];

    public static function regionLabels(): array
    {
        return [
            self::REGION_LOCAL => 'Local',
            self::REGION_INTERNATIONAL => 'International',
            self::REGION_AFRICA => 'Africa',
            self::REGION_OTHER => 'Other',
        ];
    }

    /**
     * region => [country_id => column label]
     */
    public static function regions(): array
    {
        return [
            self::REGION_LOCAL => [
                34 => 'KSA',
                154 => 'EG',
                134 => 'UAE',
                215 => 'BH',
                100 => 'SD',
                204 => 'LY',
                169 => 'KW',
                99 => 'OM',
                252 => 'ZAN',
                73 => 'TANU',
                254 => 'OAPI',
                255 => 'ARIPO',
                70 => 'NG',
            ],
            self::REGION_INTERNATIONAL => [
                200 => 'QA',
                251 => 'YE "A"',
                68 => 'YE',
                49 => 'IQ',
                256 => 'IQ "KU"',
                171 => 'JM',
                50 => 'LB',
                27 => 'SY',
                6 => 'JO',
                168 => 'BD',
                67 => 'PS "WP"',
                257 => 'PS "GZ"',
                207 => 'HN',
                172 => 'RO',
                81 => 'CO',
                177 => 'SV',
                47 => 'PH',
                7 => 'PK',
                77 => 'LK',
                143 => 'AR',
                227 => 'NZ',
                165 => 'HT',
                129 => 'RS',
                189 => 'LV',
                246 => 'AZ',
                86 => 'AF',
                92 => 'KI',
                84 => 'KG',
                194 => 'AT',
                74 => 'KZ',
                22 => 'AM',
                232 => 'USA',
                158 => 'GE',
                238 => 'CA',
                87 => 'TR',
                114 => 'MY',
                145 => 'NI',
                101 => 'IN',
                44 => 'NP',
                108 => 'UZ',
                241 => 'SG',
                29 => 'TJ',
                180 => 'TM',
                231 => 'BT',
                113 => 'VN',
                226 => 'TH',
            ],
            self::REGION_AFRICA => [
                59 => 'DZ',
                5 => 'DJ',
                89 => 'ZA',
                230 => 'SL',
                96 => 'GM',
                12 => 'NA',
                46 => 'BW',
                164 => 'MA',
                228 => 'TN',
                21 => 'SC',
                28 => 'AO',
                214 => 'KE',
                208 => 'SO',
                159 => 'ET',
                188 => 'MZ',
                118 => 'MG',
                13 => 'GH',
                51 => 'BI',
                142 => 'MU',
                117 => 'UG',
                221 => 'ZW',
                197 => 'ZM',
                116 => 'SZ',
                90 => 'CL',
                41 => 'GT',
                195 => 'AL',
                239 => 'TT',
                248 => 'IR',
                160 => 'DOM',
                216 => 'UK',
                125 => 'PNG',
                85 => 'CN',
                45 => 'XK',
                258 => 'EU',
                156 => 'LS',
                36 => 'BA',
                126 => 'RW',
                14 => 'SSD',
                190 => 'MW',
                30 => 'VE',
                69 => 'BR',
                175 => 'MX',
                213 => 'EC',
                17 => 'MD',
                82 => 'PE',
                183 => 'SR',
                243 => 'CR',
                66 => 'PA',
                54 => 'PY',
                140 => 'TG',
                135 => 'BM',
                111 => 'ID',
                88 => 'LR',
                137 => 'CU',
                162 => 'BZ',
                186 => 'BO',
                97 => 'VU',
                174 => 'BS',
                98 => 'UY',
                91 => 'MT',
                127 => 'CD',
            ],
        ];
    }

    /**
     * country_id => region key, for every mapped country.
     */
    public static function regionByCountry(): array
    {
        $map = [];
        foreach (self::regions() as $region => $countries) {
            foreach ($countries as $countryId => $label) {
                $map[$countryId] = $region;
            }
        }

        return $map;
    }

    /**
     * Sheets of the workbook, in export order.
     *
     * - group:   procedure group counted on the sheet
     * - regions: regions shown as column groups; "other" collects countries
     *            outside the fixed lists so totals stay complete
     */
    public static function sheets(): array
    {
        $allRegions = [self::REGION_LOCAL, self::REGION_INTERNATIONAL, self::REGION_AFRICA, self::REGION_OTHER];

        return [
            'general' => [
                'label' => 'General',
                'title' => 'General Statistic of Trademark',
                'group' => self::GROUP_ALL,
                'regions' => $allRegions,
            ],
            'local_filing' => [
                'label' => 'Local Filing',
                'title' => 'Statistic of Trademark (Local) Filing',
                'group' => self::GROUP_FILING,
                'regions' => [self::REGION_LOCAL],
            ],
            'international_filing' => [
                'label' => 'International Filing',
                'title' => 'Statistic of Trademark (International) Filing',
                'group' => self::GROUP_FILING,
                'regions' => [self::REGION_INTERNATIONAL],
            ],
            'africa_filing' => [
                'label' => 'Africa Filing',
                'title' => 'Statistic of Trademark (Africa) Filing',
                'group' => self::GROUP_FILING,
                'regions' => [self::REGION_AFRICA],
            ],
            'renewal' => [
                'label' => 'Renewal',
                'title' => 'Statistic of Trademark Renewal',
                'group' => self::GROUP_RENEWAL,
                'regions' => $allRegions,
            ],
            'other_procedures' => [
                'label' => 'Other Procedures',
                'title' => 'Statistic of Trademark Other Procedures',
                'group' => self::GROUP_OTHER,
                'regions' => $allRegions,
            ],
        ];
    }

    /**
     * Sheets offered in the Excel and PDF exports: every sheet except General.
     *
     * @return array<int, string>
     */
    public static function exportSheetKeys(): array
    {
        return array_values(array_diff(array_keys(self::sheets()), ['general']));
    }

    /**
     * The dates every count is based on, all taken from the trademark Details.
     *
     * @return array{label: string, description: string, unit: string}
     */
    public static function dateRule(): array
    {
        return [
            'label' => 'Filing Date / Status Date (Filed)',
            'description' => 'Filing trademarks (' . self::PROCEDURE_FILING_NAME . ') are counted on their Filing Date as entered in the trademark Details. Renewal trademarks (' . self::PROCEDURE_RENEWAL_NAME . ') and trademarks of every other procedure (Assignment, Change of Name...) are counted on the Status Date of their change to "' . self::FILED_STATUS_NAME . '", from the trademark Details / Actions Timeline.',
            'unit' => 'filings, renewals and other procedures',
        ];
    }

    public static function groupLabels(): array
    {
        return [
            self::GROUP_ALL => 'All Procedures',
            self::GROUP_FILING => 'Filing (' . self::PROCEDURE_FILING_NAME . ')',
            self::GROUP_RENEWAL => 'Renewal (' . self::PROCEDURE_RENEWAL_NAME . ')',
            self::GROUP_OTHER => 'Other Procedures',
        ];
    }
}
