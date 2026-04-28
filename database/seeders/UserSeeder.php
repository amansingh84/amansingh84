<?php

namespace Database\Seeders;

use App\Models\Outlet;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminRole = Role::where('name', 'super_admin')->firstOrFail();
        $managerRole = Role::where('name', 'outlet_manager')->firstOrFail();
        $staffRole = Role::where('name', 'staff')->firstOrFail();

        $mainOutlet = Outlet::where('code', 'JBP-MAIN')->firstOrFail();
        $indoreOutlet = Outlet::where('code', 'IND-01')->firstOrFail();

        User::updateOrCreate(['email' => 'owner@example.com'], [
            'name' => 'Business Owner',
            'password' => Hash::make('password'),
            'role_id' => $superAdminRole->id,
            'outlet_id' => $mainOutlet->id,
        ]);

        User::updateOrCreate(['email' => 'manager.indore@example.com'], [
            'name' => 'Indore Manager',
            'password' => Hash::make('password'),
            'role_id' => $managerRole->id,
            'outlet_id' => $indoreOutlet->id,
        ]);

        User::updateOrCreate(['email' => 'staff.indore@example.com'], [
            'name' => 'Indore Cashier',
            'password' => Hash::make('password'),
            'role_id' => $staffRole->id,
            'outlet_id' => $indoreOutlet->id,
        ]);
    }
}
