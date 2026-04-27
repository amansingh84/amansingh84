<?php
namespace App\Http\Controllers;

use App\Models\InventoryStock;
use App\Models\Sale;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function dailySales(): View
    {
        $rows = Sale::selectRaw('DATE(sale_date) as day, SUM(total) as total')
            ->groupBy('day')
            ->latest('day')
            ->limit(30)
            ->get();
        return view('reports.daily_sales', compact('rows'));
    }

    public function monthlySales(): View
    {
        $rows = Sale::selectRaw("DATE_FORMAT(sale_date, '%Y-%m') as month, SUM(total) as total")
            ->groupBy('month')
            ->latest('month')
            ->limit(12)
            ->get();
        return view('reports.monthly_sales', compact('rows'));
    }

    public function outletStock(): View
    {
        $rows = InventoryStock::select('outlet_id', DB::raw('SUM(quantity) as units'))
            ->with('outlet:id,name')
            ->groupBy('outlet_id')
            ->get();
        return view('reports.outlet_stock', compact('rows'));
    }

    public function lowStock(): View
    {
        $rows = InventoryStock::with(['outlet', 'variant.product'])
            ->whereHas('variant', fn ($q) => $q->whereColumn('inventory_stocks.quantity', '<=', 'product_variants.low_stock_threshold'))
            ->get();
        return view('reports.low_stock', compact('rows'));
    }
}
