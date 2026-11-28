<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
    
            $roles = ['SuperAdmin'];
 
            // Looping and Inserting Array's Permissions into Permission Table
            //foreach ($roles as $role) {
            $role =  Role::create(['name' => 'SuperAdmin']);
            // }

          $permissions = Permission::pluck('id','id')->all();

          //$user->roles()->sync(1);
          $role->syncPermissions($permissions);

      
    }
}
