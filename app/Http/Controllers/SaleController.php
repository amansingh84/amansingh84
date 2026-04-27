<?php
namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\InventoryStock;
use App\Models\Outlet;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function index(): View
    {
        $sales = Sale::latest()->paginate(20);
        return view('sales.index', compact('sales'));
    }

    public function create(): View
    {
        return view('sales.create', ['outlets' => Outlet::orderBy('name')->get(), 'stocks' => InventoryStock::with('variant.product')->where('quantity', '>', 0)->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'customer_name' => 'nullable|string|max:120',
            'customer_phone' => 'nullable|string|max:30',
            'item_stock_id' => 'required|array|min:1',
            'item_stock_id.*' => 'required|exists:inventory_stocks,id',
            'quantity' => 'required|array|min:1',
            'quantity.*' => 'required|integer|min:1',
        ]);

        DB::transaction(function () use ($data, $request): void {
            $customerId = null;
            if (! empty($data['customer_name'])) {
                $customerId = Customer::create(['name' => $data['customer_name'], 'phone' => $data['customer_phone'] ?? null])->id;
            }

            $sale = Sale::create([
                'invoice_number' => 'INV-'.now()->format('YmdHis'),
                'outlet_id' => $data['outlet_id'],
                'customer_id' => $customerId,
                'user_id' => $request->user()->id,
                'sale_date' => now(),
                'subtotal' => 0,
                'discount' => 0,
                'tax' => 0,
                'total' => 0,
            ]);

            $subtotal = 0;
            foreach ($data['item_stock_id'] as $i => $stockId) {
                $stock = InventoryStock::with('variant')->lockForUpdate()->findOrFail($stockId);
                $qty = (int) $data['quantity'][$i];
                abort_if($qty > $stock->quantity, 422, 'Sale quantity exceeds stock.');
                $lineTotal = $qty * $stock->variant->selling_price;
                $subtotal += $lineTotal;

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_variant_id' => $stock->product_variant_id,
                    'quantity' => $qty,
                    'unit_price' => $stock->variant->selling_price,
                    'line_total' => $lineTotal,
                ]);

                $stock->decrement('quantity', $qty);
            }

            $sale->update(['subtotal' => $subtotal, 'total' => $subtotal]);
        });

        return redirect()->route('sales.index')->with('success', 'Sale saved successfully.');
    }
}
