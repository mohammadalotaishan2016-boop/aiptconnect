<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

use DB;
class CreateUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
      
      
      $permissions = [
        'role-list',
        'role-create',
        'role-edit',
        'role-delete',

        'user-list',
        'user-create',
        'user-edit',
        'user-delete',

        'applicant-list',
        'applicant-create',
        'applicant-edit',
        'applicant-delete',

        'associate-list',
        'associate-create',
        'associate-edit',
        'associate-delete',

        'client-list',
        'client-create',
        'client-edit',
        'client-delete',

        'department-list',
        'department-create',
        'department-edit',
        'department-delete',

        'methode-list',
        'methode-create',
        'methode-edit',
        'methode-delete',

        'procedure-list',
        'procedure-create',
        'procedure-edit',
        'procedure-delete',

        'trademark-list',
        'trademark-create',
        'trademark-edit',
        'trademark-delete',
        'trademark-request_report', 
        'trademark-exportExcel',   
        
     ];

      // Looping and Inserting Array's Permissions into Permission Table
     foreach ($permissions as $permission) {
        Permission::create(['name' => $permission]);
      }

          $role_SuperAdmin = Role::create(['name' => 'SuperAdmin'])->givePermissionTo(Permission::all());
          $superAdmin = User::create([
            'name' => 'System Admin',
            'username' => 'AIPT_System_Admin',
            'gender' => 'male',
            'email' => 'System_Admin@aiptlaw.com',
            'email_verified_at' => now(),
            'password' => Hash::make('Apple@123'),
            'department_id' =>4,
            'manger_id' => null,
            'role_id' => 1,
            'img_path' => null,
            'status'=>1,
            'login_status'=>1,
          ])->id;

          //$superAdmin->assignRole([$role->id]);

          $permissions = Permission::pluck('id','id')->all();
         // dd($permissions);
          //$role = Role::whereName($role_SuperAdmin->name)->first();
          foreach ($permissions as $permission) {
            DB::table('model_has_permissions')
            ->insert([
                    'permission_id' => $permission,
                    'model_type'=>'App\Models\User',
                    'model_id' => $superAdmin
                ]);
          }
          DB::table('model_has_roles')
          ->insert([
                  'role_id' => 1,
                  'model_type'=>'App\Models\User',
                  'model_id' => $superAdmin
              ]);

    }
}
