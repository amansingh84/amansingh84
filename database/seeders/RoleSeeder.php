<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'super_admin', 'label' => 'Super Admin'],
            ['name' => 'outlet_manager', 'label' => 'Outlet Manager'],
            ['name' => 'staff', 'label' => 'Staff/Cashier'],
        ] as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
