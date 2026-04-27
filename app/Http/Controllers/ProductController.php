<?php
namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::with(['category', 'brand', 'variants'])->latest()->paginate(20);
        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();

        return view('products.index', compact('products', 'categories', 'brands'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:140',
            'sku' => 'required|string|max:40|unique:products,sku',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'variant_size' => 'required|array|min:1',
            'variant_size.*' => 'required|string|max:10',
            'variant_color' => 'required|array|min:1',
            'variant_color.*' => 'required|string|max:30',
            'purchase_price' => 'required|array|min:1',
            'purchase_price.*' => 'required|numeric|min:0',
            'selling_price' => 'required|array|min:1',
            'selling_price.*' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($data): void {
            $product = Product::create([
                'name' => $data['name'],
                'slug' => Str::slug($data['name']),
                'sku' => $data['sku'],
                'category_id' => $data['category_id'],
                'brand_id' => $data['brand_id'],
            ]);

            foreach ($data['variant_size'] as $index => $size) {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'size' => $size,
                    'color' => $data['variant_color'][$index],
                    'variant_code' => $product->sku.'-'.$size.'-'.Str::upper(Str::slug($data['variant_color'][$index])),
                    'purchase_price' => $data['purchase_price'][$index],
                    'selling_price' => $data['selling_price'][$index],
                    'low_stock_threshold' => 5,
                ]);
            }
        });

        return back()->with('success', 'Product and variants created successfully.');
    }
}
