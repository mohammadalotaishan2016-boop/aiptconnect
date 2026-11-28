<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\TypeClient;
use App\Models\Client;
use App\Models\Associate;
use App\Models\Applicant;
use App\Models\Methode;
use App\Models\Procedure;

class TypeClientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $TypeClients = ['corporats','individuals','states','others'];

        foreach ($TypeClients as $TypeClient ) {
            TypeClient::create([
                'type_client_name' => $TypeClient,
            ]);
        }

        Associate::create([
        'associate_name'=>'no_Associate',
        'img_path'=>null,
        'country_id'=>5,
        'added_by' => 1,
        ]);

        Client::create([
            'client_name'=>   'no_client' ,
            'country_id' => 5 ,
            'type_clients_id' => 4,
            'added_by'=>1,
            'associate_id'=>1,
            'img_path' => null,
            'following'=>null
        ]);

        Applicant::create([
        'name'=>'no_Applicant',
        'country_id'=>5,
        'added_by' => 1,
        ]);

        Methode::create([
            '_methode_name'=>   'no_Status' ,
            'color' => '#000000' ,
            'department_id' => 2,
            'added_by' => 1,
        ]);

        Procedure::create([
            'procedure_name'=> 'no_Procedure',
            'methode_id' => 1 ,
            'added_by'=> 1
        ]);
    }
}
