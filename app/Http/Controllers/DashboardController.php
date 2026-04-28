<?php

namespace App\Http\Controllers;

use App\Models\InventoryStock;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $queryOutletId = $user->isSuperAdmin() ? null : $user->outlet_id;

        $salesQuery = Sale::query();
        $stockQuery = InventoryStock::query();

        if ($queryOutletId) {
            $salesQuery->where('outlet_id', $queryOutletId);
            $stockQuery->where('outlet_id', $queryOutletId);
        }

        return view('dashboard.index', [
            'outletCount' => Outlet::count(),
            'productCount' => Product::count(),
            'todaySales' => (float) $salesQuery->whereDate('sale_date', now()->toDateString())->sum('total'),
            'stockUnits' => (int) $stockQuery->sum('quantity'),
        ]);
    }
}
