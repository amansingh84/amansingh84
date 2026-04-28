<?php

namespace Database\Seeders;

use App\Models\InventoryStock;
use App\Models\Outlet;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $variants = ProductVariant::all();

        foreach (Outlet::all() as $outlet) {
            foreach ($variants as $variant) {
                InventoryStock::updateOrCreate(
                    ['outlet_id' => $outlet->id, 'product_variant_id' => $variant->id],
                    ['quantity' => random_int(5, 40)]
                );
            }
        }
    }
}
