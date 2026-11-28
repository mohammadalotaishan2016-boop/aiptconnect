<?php

namespace Modules\POA\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\POA\Entities\POATemplate;

class POADatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            POAPermissionSeeder::class,
            POAModulePermissionsSeeder::class,
            POATypesSeeder::class,
            POAAgentsSeeder::class,
            POAActionsSeeder::class,
            POASubjectMattersSeeder::class,
            POADurationTypesSeeder::class,
            POALegalPowersSeeder::class,
            POAClausesSeeder::class,
            POATemplatesSeeder::class,
            POAActionSubjectMatterSeeder::class,
        ]);
    }
}
