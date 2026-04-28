<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $categories = ['Shirts', 'T-Shirts', 'Jeans', 'Trousers', 'Kurtas'];
        $brands = ['Urban Wear', 'Classic Line', 'Madhya Style'];

        foreach ($categories as $name) {
            Category::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        foreach ($brands as $name) {
            Brand::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        $category = Category::firstOrFail();
        $brand = Brand::firstOrFail();

        $product = Product::updateOrCreate(['sku' => 'SHIRT-1001'], [
            'name' => 'Cotton Casual Shirt',
            'slug' => 'cotton-casual-shirt',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);

        foreach ([['M', 'Blue'], ['L', 'Blue'], ['XL', 'Black']] as [$size, $color]) {
            ProductVariant::updateOrCreate(
                ['variant_code' => "{$product->sku}-{$size}-".strtoupper($color)],
                [
                    'product_id' => $product->id,
                    'size' => $size,
                    'color' => $color,
                    'purchase_price' => 450,
                    'selling_price' => 899,
                    'low_stock_threshold' => 5,
                ]
            );
        }
    }
}
