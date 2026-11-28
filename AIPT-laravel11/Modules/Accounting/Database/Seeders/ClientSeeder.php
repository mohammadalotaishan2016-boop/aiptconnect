<?php

namespace Modules\Accounting\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Accounting\Entities\Client;
use App\Models\User;
use App\Models\Country;

class ClientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->command->info('Seeding Clients...');

        // Ensure we have users and countries
        if (User::count() === 0) {
            $this->command->error('No users found. Please run user seeders first.');
            return;
        }

        if (Country::count() === 0) {
            $this->command->error('No countries found. Please run country seeders first.');
            return;
        }

        // Create 50 clients with realistic data
        Client::factory(50)->create();

        $this->command->info('Clients seeded: ' . Client::count());
    }
} 