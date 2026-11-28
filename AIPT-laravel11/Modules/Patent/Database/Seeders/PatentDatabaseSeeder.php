<?php

namespace Modules\Patent\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;

class PatentDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Model::unguard();
        
        $this->call(PatentPermissionSeeder::class);
        $this->call(ApplicationChangeSeeder::class);
        $this->call(DesignServiceTypesSeeder::class);
        $this->call(OfficialFeeRulesSeeder::class);

        // $this->call("OthersTableSeeder");
    }
}
