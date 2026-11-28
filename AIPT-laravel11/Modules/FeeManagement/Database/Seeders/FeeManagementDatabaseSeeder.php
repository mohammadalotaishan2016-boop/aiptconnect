<?php

namespace Modules\FeeManagement\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\AttorneyFee;
use Modules\FeeManagement\Entities\FeeSchedule;
use Modules\FeeManagement\Entities\FeeScheduleItem;
use Modules\FeeManagement\Entities\FeeApplication;
use Modules\FeeManagement\Services\FeeHistoryService;
use Illuminate\Support\Facades\DB;

class FeeManagementDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Model::unguard();

        $this->command->info('🌱 Starting FeeManagement comprehensive seeding...');

        // Seed permissions first (if not already seeded)
       // $this->call(FeeManagementPermissionsSeeder::class);

        // Seed comprehensive data
        DB::transaction(function () {
            $this->seedFeeCategories();
            $this->seedFeeTypes();
            $this->seedOfficialFees();
            $this->seedAttorneyFees();
            $this->seedFeeSchedules();
            $this->seedFeeApplications();
        });

        $this->command->info('✅ FeeManagement seeding completed successfully!');
        $this->printSummary();
    }

    /**
     * Seed comprehensive fee categories.
     */
    private function seedFeeCategories()
    {
        $this->command->info('  📁 Seeding Fee Categories...');

        $categories = [
            [
            'name' => 'Trademark Services',
            'code' => 'TM',
                'description' => 'Fees related to trademark registration, renewal, opposition, and maintenance',
            'type' => 'both',
            'is_active' => true,
            'display_order' => 1,
            ],
            [
            'name' => 'Patent Services',
            'code' => 'PT',
                'description' => 'Fees related to patent applications, prosecution, maintenance, and annuities',
            'type' => 'both',
            'is_active' => true,
            'display_order' => 2,
            ],
            [
            'name' => 'Copyright Services',
            'code' => 'CR',
                'description' => 'Fees related to copyright registration and protection',
            'type' => 'both',
            'is_active' => true,
            'display_order' => 3,
            ],
            [
                'name' => 'Industrial Design',
                'code' => 'ID',
                'description' => 'Fees related to industrial design registration and protection',
                'type' => 'both',
                'is_active' => true,
                'display_order' => 4,
            ],
            [
                'name' => 'Legal Services',
                'code' => 'LS',
                'description' => 'General legal services fees including consultation and representation',
                'type' => 'attorney',
                'is_active' => true,
                'display_order' => 5,
            ],
            [
                'name' => 'Translation Services',
                'code' => 'TS',
                'description' => 'Translation and interpretation services for IP documents',
                'type' => 'attorney',
                'is_active' => true,
                'display_order' => 6,
            ],
            [
                'name' => 'Document Services',
                'code' => 'DS',
                'description' => 'Document preparation, notarization, and legalization',
                'type' => 'attorney',
                'is_active' => true,
                'display_order' => 7,
            ],
            [
                'name' => 'Licensing & Agreements',
                'code' => 'LA',
                'description' => 'Licensing agreements, franchising, and IP transfer services',
                'type' => 'attorney',
                'is_active' => true,
                'display_order' => 8,
            ],
            [
                'name' => 'Litigation & Disputes',
                'code' => 'LD',
                'description' => 'IP litigation, opposition, and dispute resolution services',
                'type' => 'attorney',
                'is_active' => true,
                'display_order' => 9,
            ],
            [
                'name' => 'Watching Services',
                'code' => 'WS',
                'description' => 'Trademark watching and monitoring services',
                'type' => 'attorney',
                'is_active' => true,
                'display_order' => 10,
            ],
        ];

        foreach ($categories as $category) {
            FeeCategory::updateOrCreate(
                ['code' => $category['code']],
                array_merge($category, [
            'created_by' => 1,
            'updated_by' => 1,
                ])
            );
        }

        $this->command->info('     ✓ Created ' . count($categories) . ' fee categories');
    }

    /**
     * Seed comprehensive fee types.
     */
    private function seedFeeTypes()
    {
        $this->command->info('  📋 Seeding Fee Types...');

        $categories = FeeCategory::all()->keyBy('code');

        $feeTypes = [
            // Trademark Fee Types
            ['category' => 'TM', 'code' => 'TM-FILING', 'name' => 'Trademark Filing Fee', 'classification' => 'official', 'is_recurring' => false],
            ['category' => 'TM', 'code' => 'TM-RENEWAL', 'name' => 'Trademark Renewal Fee', 'classification' => 'official', 'is_recurring' => true, 'recurring_period_months' => 120],
            ['category' => 'TM', 'code' => 'TM-OPPOSITION', 'name' => 'Opposition Filing Fee', 'classification' => 'official', 'is_recurring' => false],
            ['category' => 'TM', 'code' => 'TM-ASSIGNMENT', 'name' => 'Assignment Recording Fee', 'classification' => 'official', 'is_recurring' => false],
            ['category' => 'TM', 'code' => 'TM-CERTIFICATE', 'name' => 'Certificate Copy Fee', 'classification' => 'official', 'is_recurring' => false],
            ['category' => 'TM', 'code' => 'TM-SEARCH', 'name' => 'Trademark Search Service', 'classification' => 'attorney', 'is_recurring' => false],
            ['category' => 'TM', 'code' => 'TM-FILING-SVC', 'name' => 'Trademark Filing Service', 'classification' => 'attorney', 'is_recurring' => false],
            ['category' => 'TM', 'code' => 'TM-RENEWAL-SVC', 'name' => 'Renewal Processing Service', 'classification' => 'attorney', 'is_recurring' => false],
            ['category' => 'TM', 'code' => 'TM-MONITORING', 'name' => 'Trademark Monitoring', 'classification' => 'attorney', 'is_recurring' => true, 'recurring_period_months' => 12],
            ['category' => 'TM', 'code' => 'TM-RESPONSE', 'name' => 'Office Action Response', 'classification' => 'attorney', 'is_recurring' => false],

            // Patent Fee Types
            ['category' => 'PT', 'code' => 'PT-FILING', 'name' => 'Patent Filing Fee', 'classification' => 'official', 'is_recurring' => false],
            ['category' => 'PT', 'code' => 'PT-SEARCH', 'name' => 'Patent Search Fee', 'classification' => 'official', 'is_recurring' => false],
            ['category' => 'PT', 'code' => 'PT-EXAMINATION', 'name' => 'Patent Examination Fee', 'classification' => 'official', 'is_recurring' => false],
            ['category' => 'PT', 'code' => 'PT-ANNUITY', 'name' => 'Patent Annuity Fee', 'classification' => 'official', 'is_recurring' => true, 'recurring_period_months' => 12],
            ['category' => 'PT', 'code' => 'PT-GRANT', 'name' => 'Patent Grant Fee', 'classification' => 'official', 'is_recurring' => false],
            ['category' => 'PT', 'code' => 'PT-DRAFTING', 'name' => 'Patent Drafting Service', 'classification' => 'attorney', 'is_recurring' => false],
            ['category' => 'PT', 'code' => 'PT-PROSECUTION', 'name' => 'Patent Prosecution Service', 'classification' => 'attorney', 'is_recurring' => false],
            ['category' => 'PT', 'code' => 'PT-OPINION', 'name' => 'Patentability Opinion', 'classification' => 'attorney', 'is_recurring' => false],
            ['category' => 'PT', 'code' => 'PT-TRANSLATION', 'name' => 'Patent Translation', 'classification' => 'attorney', 'is_recurring' => false],

            // Copyright Fee Types
            ['category' => 'CR', 'code' => 'CR-FILING', 'name' => 'Copyright Registration Fee', 'classification' => 'official', 'is_recurring' => false],
            ['category' => 'CR', 'code' => 'CR-RENEWAL', 'name' => 'Copyright Renewal Fee', 'classification' => 'official', 'is_recurring' => true, 'recurring_period_months' => 60],
            ['category' => 'CR', 'code' => 'CR-SERVICE', 'name' => 'Copyright Filing Service', 'classification' => 'attorney', 'is_recurring' => false],

            // Industrial Design Fee Types
            ['category' => 'ID', 'code' => 'ID-FILING', 'name' => 'Design Filing Fee', 'classification' => 'official', 'is_recurring' => false],
            ['category' => 'ID', 'code' => 'ID-RENEWAL', 'name' => 'Design Renewal Fee', 'classification' => 'official', 'is_recurring' => true, 'recurring_period_months' => 60],
            ['category' => 'ID', 'code' => 'ID-SERVICE', 'name' => 'Design Filing Service', 'classification' => 'attorney', 'is_recurring' => false],

            // Legal Services
            ['category' => 'LS', 'code' => 'LS-CONSULT', 'name' => 'Legal Consultation', 'classification' => 'attorney', 'is_recurring' => false],
            ['category' => 'LS', 'code' => 'LS-CONTRACT', 'name' => 'Contract Drafting', 'classification' => 'attorney', 'is_recurring' => false],
            ['category' => 'LS', 'code' => 'LS-DUE-DILIGENCE', 'name' => 'IP Due Diligence', 'classification' => 'attorney', 'is_recurring' => false],

            // Translation Services
            ['category' => 'TS', 'code' => 'TS-DOCUMENT', 'name' => 'Document Translation', 'classification' => 'attorney', 'is_recurring' => false],
            ['category' => 'TS', 'code' => 'TS-CERTIFIED', 'name' => 'Certified Translation', 'classification' => 'attorney', 'is_recurring' => false],

            // Document Services
            ['category' => 'DS', 'code' => 'DS-NOTARY', 'name' => 'Notarization Service', 'classification' => 'attorney', 'is_recurring' => false],
            ['category' => 'DS', 'code' => 'DS-LEGALIZATION', 'name' => 'Document Legalization', 'classification' => 'attorney', 'is_recurring' => false],

            // Licensing & Agreements
            ['category' => 'LA', 'code' => 'LA-DRAFTING', 'name' => 'License Agreement Drafting', 'classification' => 'attorney', 'is_recurring' => false],
            ['category' => 'LA', 'code' => 'LA-NEGOTIATION', 'name' => 'License Negotiation', 'classification' => 'attorney', 'is_recurring' => false],

            // Litigation & Disputes
            ['category' => 'LD', 'code' => 'LD-OPPOSITION', 'name' => 'Opposition Service', 'classification' => 'attorney', 'is_recurring' => false],
            ['category' => 'LD', 'code' => 'LD-APPEAL', 'name' => 'Appeal Service', 'classification' => 'attorney', 'is_recurring' => false],

            // Watching Services
            ['category' => 'WS', 'code' => 'WS-MONITORING', 'name' => 'Trademark Watching Service', 'classification' => 'attorney', 'is_recurring' => true, 'recurring_period_months' => 12],
        ];

        $count = 0;
        foreach ($feeTypes as $type) {
            $categoryCode = $type['category'];
            unset($type['category']);

            if (isset($categories[$categoryCode])) {
                FeeType::updateOrCreate(
                    ['code' => $type['code']],
                    array_merge($type, [
                        'category_id' => $categories[$categoryCode]->id,
                        'description' => $type['name'] . ' - ' . ucfirst($type['classification']),
                        'requires_approval' => $type['classification'] === 'official',
                        'is_taxable' => $type['classification'] === 'attorney',
                        'tax_percentage' => $type['classification'] === 'attorney' ? 15.00 : 0.00,
            'is_active' => true,
            'created_by' => 1,
            'updated_by' => 1,
                    ])
                );
                $count++;
            }
        }

        $this->command->info('     ✓ Created ' . $count . ' fee types');
    }

    /**
     * Seed comprehensive official fees.
     */
    private function seedOfficialFees()
    {
        $this->command->info('  🏛️  Seeding Official Fees...');

        $feeTypes = FeeType::where('classification', 'official')->get()->keyBy('code');

        // Countries with their IDs (common IP jurisdictions)
        $countries = [
            ['id' => 192, 'name' => 'Saudi Arabia', 'code' => 'SA', 'currency' => 'SAR', 'rate' => 1.00],
            ['id' => 233, 'name' => 'United States', 'code' => 'US', 'currency' => 'USD', 'rate' => 3.75],
            ['id' => 101, 'name' => 'United Kingdom', 'code' => 'GB', 'currency' => 'GBP', 'rate' => 4.70],
            ['id' => 75, 'name' => 'Germany', 'code' => 'DE', 'currency' => 'EUR', 'rate' => 4.06],
            ['id' => 224, 'name' => 'United Arab Emirates', 'code' => 'AE', 'currency' => 'AED', 'rate' => 1.02],
            ['id' => 119, 'name' => 'Kuwait', 'code' => 'KW', 'currency' => 'KWD', 'rate' => 12.19],
            ['id' => 182, 'name' => 'Qatar', 'code' => 'QA', 'currency' => 'QAR', 'rate' => 1.03],
            ['id' => 19, 'name' => 'Bahrain', 'code' => 'BH', 'currency' => 'BHD', 'rate' => 9.93],
            ['id' => 165, 'name' => 'Oman', 'code' => 'OM', 'currency' => 'OMR', 'rate' => 9.74],
            ['id' => 115, 'name' => 'Jordan', 'code' => 'JO', 'currency' => 'JOD', 'rate' => 5.28],
        ];

        $officialFees = [
            // Trademark Filing Fees
            ['type' => 'TM-FILING', 'country' => 192, 'amount' => 1000, 'body' => 'SAIP', 'ref' => 'SAIP-TM-2025-001'],
            ['type' => 'TM-FILING', 'country' => 233, 'amount' => 350, 'body' => 'USPTO', 'ref' => 'USPTO-TM-2025-001'],
            ['type' => 'TM-FILING', 'country' => 101, 'amount' => 170, 'body' => 'UKIPO', 'ref' => 'UKIPO-TM-2025-001'],
            ['type' => 'TM-FILING', 'country' => 75, 'amount' => 290, 'body' => 'DPMA', 'ref' => 'DPMA-TM-2025-001'],
            ['type' => 'TM-FILING', 'country' => 224, 'amount' => 3000, 'body' => 'UAE Ministry of Economy', 'ref' => 'UAE-TM-2025-001'],
            ['type' => 'TM-FILING', 'country' => 119, 'amount' => 50, 'body' => 'Kuwait MoCI', 'ref' => 'KW-TM-2025-001'],

            // Trademark Renewal Fees
            ['type' => 'TM-RENEWAL', 'country' => 192, 'amount' => 2000, 'body' => 'SAIP', 'ref' => 'SAIP-TM-RNW-2025'],
            ['type' => 'TM-RENEWAL', 'country' => 233, 'amount' => 525, 'body' => 'USPTO', 'ref' => 'USPTO-TM-RNW-2025'],
            ['type' => 'TM-RENEWAL', 'country' => 101, 'amount' => 200, 'body' => 'UKIPO', 'ref' => 'UKIPO-TM-RNW-2025'],
            ['type' => 'TM-RENEWAL', 'country' => 75, 'amount' => 750, 'body' => 'DPMA', 'ref' => 'DPMA-TM-RNW-2025'],

            // Patent Filing Fees
            ['type' => 'PT-FILING', 'country' => 192, 'amount' => 5000, 'body' => 'SAIP', 'ref' => 'SAIP-PT-2025-001'],
            ['type' => 'PT-FILING', 'country' => 233, 'amount' => 1820, 'body' => 'USPTO', 'ref' => 'USPTO-PT-2025-001'],
            ['type' => 'PT-FILING', 'country' => 101, 'amount' => 280, 'body' => 'UKIPO', 'ref' => 'UKIPO-PT-2025-001'],
            ['type' => 'PT-FILING', 'country' => 75, 'amount' => 350, 'body' => 'DPMA', 'ref' => 'DPMA-PT-2025-001'],

            // Patent Examination Fees
            ['type' => 'PT-EXAMINATION', 'country' => 192, 'amount' => 3000, 'body' => 'SAIP', 'ref' => 'SAIP-PT-EX-2025'],
            ['type' => 'PT-EXAMINATION', 'country' => 233, 'amount' => 760, 'body' => 'USPTO', 'ref' => 'USPTO-PT-EX-2025'],
            ['type' => 'PT-EXAMINATION', 'country' => 101, 'amount' => 130, 'body' => 'UKIPO', 'ref' => 'UKIPO-PT-EX-2025'],

            // Patent Annuity Fees (Year 3)
            ['type' => 'PT-ANNUITY', 'country' => 192, 'amount' => 1500, 'body' => 'SAIP', 'ref' => 'SAIP-PT-ANN3-2025'],
            ['type' => 'PT-ANNUITY', 'country' => 233, 'amount' => 1600, 'body' => 'USPTO', 'ref' => 'USPTO-PT-ANN-2025'],
            ['type' => 'PT-ANNUITY', 'country' => 101, 'amount' => 50, 'body' => 'UKIPO', 'ref' => 'UKIPO-PT-ANN3-2025'],

            // Copyright Fees
            ['type' => 'CR-FILING', 'country' => 192, 'amount' => 500, 'body' => 'SAIP', 'ref' => 'SAIP-CR-2025-001'],
            ['type' => 'CR-FILING', 'country' => 233, 'amount' => 55, 'body' => 'US Copyright Office', 'ref' => 'USCO-2025-001'],

            // Industrial Design Fees
            ['type' => 'ID-FILING', 'country' => 192, 'amount' => 800, 'body' => 'SAIP', 'ref' => 'SAIP-ID-2025-001'],
            ['type' => 'ID-FILING', 'country' => 233, 'amount' => 510, 'body' => 'USPTO', 'ref' => 'USPTO-ID-2025-001'],
            ['type' => 'ID-FILING', 'country' => 101, 'amount' => 50, 'body' => 'UKIPO', 'ref' => 'UKIPO-ID-2025-001'],
        ];

        $count = 0;
        foreach ($officialFees as $fee) {
            $feeTypeCode = $fee['type'];
            $countryId = $fee['country'];

            if (!isset($feeTypes[$feeTypeCode])) {
                continue;
            }

            $country = collect($countries)->firstWhere('id', $countryId);
            if (!$country) {
                continue;
            }

            OfficialFee::updateOrCreate(
                [
                    'fee_type_id' => $feeTypes[$feeTypeCode]->id,
                    'country_id' => $countryId,
                    'reference_number' => $fee['ref'],
                ],
                [
                    'official_body' => $fee['body'],
                    'base_amount' => $fee['amount'],
                    'currency' => $country['currency'],
                    'exchange_rate' => $country['rate'],
                    'effective_from' => now()->startOfYear(),
                    'effective_to' => null,
                    'status' => 'active',
                    'notes' => 'Official fee for ' . $country['name'],
                    'approved_by' => 1,
                    'approved_at' => now(),
            'created_by' => 1,
            'updated_by' => 1,
                ]
            );
            $count++;
        }

        // Add some draft fees (pending approval)
        $draftFees = [
            ['type' => 'TM-OPPOSITION', 'country' => 192, 'amount' => 3000, 'body' => 'SAIP', 'ref' => 'SAIP-TM-OPP-DRAFT'],
            ['type' => 'TM-ASSIGNMENT', 'country' => 192, 'amount' => 500, 'body' => 'SAIP', 'ref' => 'SAIP-TM-ASS-DRAFT'],
        ];

        foreach ($draftFees as $fee) {
            if (!isset($feeTypes[$fee['type']])) {
                continue;
            }

            OfficialFee::updateOrCreate(
                [
                    'fee_type_id' => $feeTypes[$fee['type']]->id,
                    'country_id' => $fee['country'],
                    'reference_number' => $fee['ref'],
                ],
                [
                    'official_body' => $fee['body'],
                    'base_amount' => $fee['amount'],
                    'currency' => 'SAR',
                    'exchange_rate' => 1.00,
                    'effective_from' => now()->addMonth(),
                    'status' => 'draft',
                    'notes' => 'Pending approval - New fee for 2025',
            'created_by' => 1,
            'updated_by' => 1,
                ]
            );
            $count++;
        }

        $this->command->info('     ✓ Created ' . $count . ' official fees');
    }

    /**
     * Seed comprehensive attorney fees.
     */
    private function seedAttorneyFees()
    {
        $this->command->info('  💼 Seeding Attorney Fees...');

        $feeTypes = FeeType::where('classification', 'attorney')->get()->keyBy('code');
        $serviceTiers = ['Standard', 'Premium', 'Express'];

        $attorneyFees = [
            // Trademark Search Services
            ['type' => 'TM-SEARCH', 'tier' => 'Standard', 'model' => 'fixed', 'amount' => 2000, 'desc' => 'Basic trademark search'],
            ['type' => 'TM-SEARCH', 'tier' => 'Premium', 'model' => 'fixed', 'amount' => 3500, 'desc' => 'Comprehensive search with opinion'],
            ['type' => 'TM-SEARCH', 'tier' => 'Express', 'model' => 'fixed', 'amount' => 5000, 'desc' => 'Express search (24-48 hours)'],

            // Trademark Filing Services
            ['type' => 'TM-FILING-SVC', 'tier' => 'Standard', 'model' => 'fixed', 'amount' => 1500, 'desc' => 'Standard filing service'],
            ['type' => 'TM-FILING-SVC', 'tier' => 'Premium', 'model' => 'fixed', 'amount' => 2500, 'desc' => 'Premium filing with consultation'],
            ['type' => 'TM-FILING-SVC', 'tier' => 'Express', 'model' => 'fixed', 'amount' => 4000, 'desc' => 'Express filing service'],

            // Trademark Monitoring
            ['type' => 'TM-MONITORING', 'tier' => 'Standard', 'model' => 'fixed', 'amount' => 1200, 'desc' => 'Annual monitoring service'],
            ['type' => 'TM-MONITORING', 'tier' => 'Premium', 'model' => 'fixed', 'amount' => 2000, 'desc' => 'Enhanced monitoring with reports'],

            // Office Action Response
            ['type' => 'TM-RESPONSE', 'tier' => 'Standard', 'model' => 'hourly', 'amount' => 500, 'hours' => 4, 'desc' => 'Office action response'],
            ['type' => 'TM-RESPONSE', 'tier' => 'Premium', 'model' => 'hourly', 'amount' => 700, 'hours' => 6, 'desc' => 'Complex office action'],

            // Patent Drafting
            ['type' => 'PT-DRAFTING', 'tier' => 'Standard', 'model' => 'fixed', 'amount' => 15000, 'desc' => 'Standard patent drafting'],
            ['type' => 'PT-DRAFTING', 'tier' => 'Premium', 'model' => 'fixed', 'amount' => 25000, 'desc' => 'Complex patent drafting'],

            // Patent Prosecution
            ['type' => 'PT-PROSECUTION', 'tier' => 'Standard', 'model' => 'hourly', 'amount' => 800, 'hours' => 10, 'desc' => 'Patent prosecution'],
            ['type' => 'PT-PROSECUTION', 'tier' => 'Premium', 'model' => 'hourly', 'amount' => 1200, 'hours' => 15, 'desc' => 'Complex prosecution'],

            // Patentability Opinion
            ['type' => 'PT-OPINION', 'tier' => 'Standard', 'model' => 'fixed', 'amount' => 5000, 'desc' => 'Patentability opinion'],
            ['type' => 'PT-OPINION', 'tier' => 'Premium', 'model' => 'fixed', 'amount' => 8000, 'desc' => 'Detailed patentability analysis'],

            // Legal Consultation
            ['type' => 'LS-CONSULT', 'tier' => 'Standard', 'model' => 'hourly', 'amount' => 500, 'hours' => 1, 'desc' => 'Legal consultation'],
            ['type' => 'LS-CONSULT', 'tier' => 'Premium', 'model' => 'hourly', 'amount' => 800, 'hours' => 1, 'desc' => 'Senior attorney consultation'],

            // Contract Drafting
            ['type' => 'LS-CONTRACT', 'tier' => 'Standard', 'model' => 'fixed', 'amount' => 3000, 'desc' => 'Standard contract drafting'],
            ['type' => 'LS-CONTRACT', 'tier' => 'Premium', 'model' => 'fixed', 'amount' => 5000, 'desc' => 'Complex contract drafting'],

            // Translation Services
            ['type' => 'TS-DOCUMENT', 'tier' => 'Standard', 'model' => 'percentage', 'amount' => 0.25, 'desc' => 'Per word translation', 'min' => 200, 'max' => 10000],
            ['type' => 'TS-CERTIFIED', 'tier' => 'Standard', 'model' => 'percentage', 'amount' => 0.35, 'desc' => 'Certified translation per word', 'min' => 300, 'max' => 15000],

            // Opposition Service
            ['type' => 'LD-OPPOSITION', 'tier' => 'Standard', 'model' => 'fixed', 'amount' => 8000, 'desc' => 'Opposition filing and representation'],
            ['type' => 'LD-OPPOSITION', 'tier' => 'Premium', 'model' => 'fixed', 'amount' => 15000, 'desc' => 'Complex opposition case'],

            // License Drafting
            ['type' => 'LA-DRAFTING', 'tier' => 'Standard', 'model' => 'fixed', 'amount' => 5000, 'desc' => 'License agreement drafting'],
            ['type' => 'LA-DRAFTING', 'tier' => 'Premium', 'model' => 'fixed', 'amount' => 10000, 'desc' => 'Complex license agreement'],
        ];

        $count = 0;
        foreach ($attorneyFees as $fee) {
            if (!isset($feeTypes[$fee['type']])) {
                continue;
            }

            $data = [
                'fee_type_id' => $feeTypes[$fee['type']]->id,
                'country_id' => null, // Global service
                'service_tier' => $fee['tier'],
                'pricing_model' => $fee['model'],
                'base_amount' => $fee['amount'],
            'currency' => 'SAR',
                'exchange_rate' => 1.00,
            'effective_from' => now()->startOfYear(),
            'effective_to' => null,
            'status' => 'active',
                'description' => $fee['desc'],
                'is_negotiable' => in_array($fee['tier'], ['Premium', 'Express']),
                'requires_client_approval' => $fee['amount'] > 10000,
            'approved_by' => 1,
            'approved_at' => now(),
            'created_by' => 1,
            'updated_by' => 1,
            ];

            if ($fee['model'] === 'hourly' && isset($fee['hours'])) {
                $data['hourly_rate'] = $fee['amount'];
                $data['estimated_hours'] = $fee['hours'];
                $data['base_amount'] = $fee['amount'] * $fee['hours'];
            }

            if (isset($fee['min'])) {
                $data['minimum_amount'] = $fee['min'];
            }

            if (isset($fee['max'])) {
                $data['maximum_amount'] = $fee['max'];
            }

            if ($fee['model'] === 'percentage') {
                $data['percentage_rate'] = $fee['amount'];
            }

            AttorneyFee::updateOrCreate(
                [
                    'fee_type_id' => $feeTypes[$fee['type']]->id,
                    'service_tier' => $fee['tier'],
                ],
                $data
            );
            $count++;
        }

        $this->command->info('     ✓ Created ' . $count . ' attorney fees');
    }

    /**
     * Seed fee schedules.
     */
    private function seedFeeSchedules()
    {
        $this->command->info('  📅 Seeding Fee Schedules...');

        $categories = FeeCategory::all()->keyBy('code');

        // Check if TM category exists
        $tmCategoryId = isset($categories['TM']) ? $categories['TM']->id : null;
        $ptCategoryId = isset($categories['PT']) ? $categories['PT']->id : null;

        if (!$tmCategoryId) {
            $this->command->warn('     ⚠ TM category not found, skipping TM schedules');
            return;
        }

        // Clean up any existing schedules with invalid category_id to avoid foreign key errors
        // Delete orphaned schedules (schedules that reference non-existent categories)
        try {
            $validCategoryIds = $categories->pluck('id')->toArray();
            if (!empty($validCategoryIds)) {
                FeeSchedule::whereNotNull('category_id')
                    ->whereNotIn('category_id', $validCategoryIds)
                    ->delete();
            }
        } catch (\Exception $e) {
            $this->command->warn('     ⚠ Could not clean orphaned schedules: ' . $e->getMessage());
        }

        // Standard Schedule for Trademark Services
        // First check if schedule exists and delete if it has invalid category
        $existingSchedule = FeeSchedule::where('code', 'STD-TM-2025')->first();
        if ($existingSchedule && $existingSchedule->category_id && !in_array($existingSchedule->category_id, $categories->pluck('id')->toArray())) {
            $existingSchedule->delete();
        }
        
        $tmSchedule = FeeSchedule::updateOrCreate(
            ['code' => 'STD-TM-2025'],
            [
                'name' => 'Standard Trademark Package 2025',
                'description' => 'Standard trademark services package for 2025',
                'category_id' => $tmCategoryId,
                'schedule_type' => 'standard',
                'client_id' => null,
                'valid_from' => now()->startOfYear(),
                'valid_to' => now()->endOfYear(),
                'is_active' => true,
                'priority' => 10,
            'approved_by' => 1,
            'approved_at' => now(),
            'created_by' => 1,
            'updated_by' => 1,
            ]
        );

        // Promotional Schedule
        $existingPromo = FeeSchedule::where('code', 'PROMO-Q1-2025')->first();
        if ($existingPromo && $existingPromo->category_id && !in_array($existingPromo->category_id, $categories->pluck('id')->toArray())) {
            $existingPromo->delete();
        }
        
        $promoSchedule = FeeSchedule::updateOrCreate(
            ['code' => 'PROMO-Q1-2025'],
            [
                'name' => 'Q1 2025 Promotional Package',
                'description' => '20% discount on all trademark services for Q1 2025',
                'category_id' => $tmCategoryId,
                'schedule_type' => 'promotional',
                'client_id' => null,
                'valid_from' => now()->startOfQuarter(),
                'valid_to' => now()->addMonths(3),
                'is_active' => true,
                'priority' => 20,
            'approved_by' => 1,
            'approved_at' => now(),
            'created_by' => 1,
            'updated_by' => 1,
            ]
        );

        // Patent Services Schedule
        $ptSchedule = null;
        if ($ptCategoryId) {
            $existingPt = FeeSchedule::where('code', 'STD-PT-2025')->first();
            if ($existingPt && $existingPt->category_id && !in_array($existingPt->category_id, $categories->pluck('id')->toArray())) {
                $existingPt->delete();
            }
            
            $ptSchedule = FeeSchedule::updateOrCreate(
                ['code' => 'STD-PT-2025'],
                [
                    'name' => 'Standard Patent Package 2025',
                    'description' => 'Comprehensive patent services for 2025',
                    'category_id' => $ptCategoryId,
                    'schedule_type' => 'standard',
                    'client_id' => null,
                    'valid_from' => now()->startOfYear(),
                    'valid_to' => now()->endOfYear(),
                    'is_active' => true,
                    'priority' => 10,
            'approved_by' => 1,
            'approved_at' => now(),
            'created_by' => 1,
            'updated_by' => 1,
                ]
            );
        }

        // Add schedule items
        $officialFees = OfficialFee::where('status', 'active')->limit(5)->get();
        $attorneyFees = AttorneyFee::where('status', 'active')->limit(5)->get();

        $itemCount = 0;
        foreach ($officialFees as $index => $fee) {
            FeeScheduleItem::updateOrCreate(
                [
                    'schedule_id' => $tmSchedule->id,
                    'official_fee_id' => $fee->id,
                ],
                [
                    'discount_percentage' => 0,
                    'discount_amount' => 0,
                    'markup_percentage' => 0,
                    'markup_amount' => 0,
                    'notes' => 'Standard official fee',
                ]
            );
            $itemCount++;
        }

        foreach ($attorneyFees as $index => $fee) {
            FeeScheduleItem::updateOrCreate(
                [
                    'schedule_id' => $tmSchedule->id,
                    'attorney_fee_id' => $fee->id,
                ],
                [
                    'discount_percentage' => 0,
                    'discount_amount' => 0,
                    'markup_percentage' => 0,
                    'markup_amount' => 0,
                    'notes' => 'Standard attorney fee',
                ]
            );
            $itemCount++;
        }

        // Add promotional items with discount
        foreach ($attorneyFees->take(3) as $index => $fee) {
            FeeScheduleItem::updateOrCreate(
                [
                    'schedule_id' => $promoSchedule->id,
                    'attorney_fee_id' => $fee->id,
                ],
                [
                    'discount_percentage' => 20.00,
                    'discount_amount' => 0, // Will be calculated as percentage
                    'markup_percentage' => 0,
                    'markup_amount' => 0,
                    'notes' => 'Q1 promotional discount - 20% off',
                ]
            );
            $itemCount++;
        }

        $this->command->info('     ✓ Created 3 fee schedules with ' . $itemCount . ' items');
    }

    /**
     * Seed fee applications (sample usage tracking).
     */
    private function seedFeeApplications()
    {
        $this->command->info('  📊 Seeding Fee Applications...');

        // This would normally link to actual invoices or applications
        // For now, we'll create some sample data to demonstrate the feature

        $officialFees = OfficialFee::where('status', 'active')->limit(3)->get();
        $attorneyFees = AttorneyFee::where('status', 'active')->limit(3)->get();

        $count = 0;

        // Sample applications for official fees
        foreach ($officialFees as $fee) {
            $unitPrice = $fee->amount_in_sar;
            $quantity = 1;
            $discountAmount = 0;
            $taxPercentage = 0; // Official fees usually no tax
            $taxAmount = 0;
            $total = ($unitPrice * $quantity) - $discountAmount + $taxAmount;

            FeeApplication::create([
                'related_type' => 'App\\Models\\TradeMarkTicket', // Example polymorphic type
                'related_id' => rand(1, 100), // Placeholder ID
                'official_fee_id' => $fee->id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'currency' => 'SAR',
                'discount_amount' => $discountAmount,
                'tax_percentage' => $taxPercentage,
                'tax_amount' => $taxAmount,
                'total_amount' => $total,
                'notes' => 'Sample application for ' . $fee->feeType->name,
                'status' => 'applied',
                'applied_by' => 1,
                'applied_at' => now(),
            ]);
            $count++;
        }

        // Sample applications for attorney fees
        foreach ($attorneyFees as $fee) {
            $unitPrice = $fee->amount_in_sar;
            $quantity = 1;
            $discountAmount = 0;
            $taxPercentage = 15.00; // Attorney fees usually have VAT
            $taxAmount = (($unitPrice * $quantity) - $discountAmount) * ($taxPercentage / 100);
            $total = ($unitPrice * $quantity) - $discountAmount + $taxAmount;

            FeeApplication::create([
                'related_type' => 'App\\Models\\TradeMarkTicket',
                'related_id' => rand(1, 100),
                'attorney_fee_id' => $fee->id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'currency' => 'SAR',
                'discount_amount' => $discountAmount,
                'tax_percentage' => $taxPercentage,
                'tax_amount' => $taxAmount,
                'total_amount' => $total,
                'notes' => 'Sample application for ' . $fee->feeType->name,
                'status' => 'invoiced',
                'applied_by' => 1,
                'applied_at' => now()->subDays(5),
            ]);
            $count++;
        }

        $this->command->info('     ✓ Created ' . $count . ' fee applications');
    }

    /**
     * Print seeding summary.
     */
    private function printSummary()
    {
        $this->command->info('');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->command->info('📊 SEEDING SUMMARY');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->command->info('  📁 Categories:        ' . FeeCategory::count());
        $this->command->info('  📋 Fee Types:         ' . FeeType::count());
        $this->command->info('  🏛️  Official Fees:     ' . OfficialFee::count());
        $this->command->info('  💼 Attorney Fees:     ' . AttorneyFee::count());
        $this->command->info('  📅 Fee Schedules:     ' . FeeSchedule::count());
        $this->command->info('  📑 Schedule Items:    ' . FeeScheduleItem::count());
        $this->command->info('  📊 Fee Applications:  ' . FeeApplication::count());
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->command->info('');
        $this->command->info('✨ All fee management data has been seeded successfully!');
        $this->command->info('🌐 Access the module at: http://127.0.0.1:8000/fee-management');
        $this->command->info('');
    }
}
