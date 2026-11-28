<?php

namespace Modules\Patent\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DesignServiceTypesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $serviceTypes = [
            [
                'service_name' => 'Our prosecution',
                'description' => 'Our prosecution service',
                'table_type' => 'pt_design_tkts',
            ],
            [
                'service_name' => 'Just filing',
                'description' => 'Just filing service',
                'table_type' => 'pt_design_tkts',
            ],
            [
                'service_name' => 'Annual fees services',
                'description' => 'Annual fees services',
                'table_type' => 'pt_design_tkts',
            ],
            [
                'service_name' => 'Our prosecution (PPH)',
                'description' => 'Our prosecution (PPH) service',
                'table_type' => 'pt_design_tkts',
            ],
            [
                'service_name' => 'Our prosecution (Div Application)',
                'description' => 'Our prosecution (Div Application) service',
                'table_type' => 'pt_design_tkts',
            ],
        ];

        foreach ($serviceTypes as $serviceType) {
            // Check if service type already exists
            $exists = DB::table('pt_service_types')
                ->where('service_name', $serviceType['service_name'])
                ->where('table_type', $serviceType['table_type'])
                ->exists();

            if (!$exists) {
                DB::table('pt_service_types')->insert(array_merge($serviceType, [
                    'added_by' => 1, // System user
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }
}


