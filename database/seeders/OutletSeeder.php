<?php

namespace Database\Seeders;

use App\Models\Outlet;
use Illuminate\Database\Seeder;

class OutletSeeder extends Seeder
{
    public function run(): void
    {
        $outlets = [
            ['name' => 'Jabalpur Main Outlet', 'code' => 'JBP-MAIN', 'city' => 'Jabalpur', 'state' => 'Madhya Pradesh', 'is_main' => true],
            ['name' => 'Indore Outlet', 'code' => 'IND-01', 'city' => 'Indore', 'state' => 'Madhya Pradesh'],
            ['name' => 'Bhopal Outlet', 'code' => 'BPL-01', 'city' => 'Bhopal', 'state' => 'Madhya Pradesh'],
            ['name' => 'Gwalior Outlet', 'code' => 'GWL-01', 'city' => 'Gwalior', 'state' => 'Madhya Pradesh'],
            ['name' => 'Ujjain Outlet', 'code' => 'UJN-01', 'city' => 'Ujjain', 'state' => 'Madhya Pradesh'],
            ['name' => 'Sagar Outlet', 'code' => 'SGR-01', 'city' => 'Sagar', 'state' => 'Madhya Pradesh'],
            ['name' => 'Satna Outlet', 'code' => 'STN-01', 'city' => 'Satna', 'state' => 'Madhya Pradesh'],
            ['name' => 'Rewa Outlet', 'code' => 'RWA-01', 'city' => 'Rewa', 'state' => 'Madhya Pradesh'],
            ['name' => 'Katni Outlet', 'code' => 'KTN-01', 'city' => 'Katni', 'state' => 'Madhya Pradesh'],
        ];

        foreach ($outlets as $outlet) {
            Outlet::updateOrCreate(['code' => $outlet['code']], [
                ...$outlet,
                'address' => $outlet['city'].', '.$outlet['state'],
                'is_active' => true,
            ]);
        }
    }
}
