<?php
namespace App\Http\Controllers;

use App\Models\InventoryStock;
use Illuminate\Contracts\View\View;

class InventoryController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        $stocks = InventoryStock::query()
            ->with(['outlet', 'variant.product'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('outlet_id', $user->outlet_id))
            ->orderByDesc('quantity')
            ->paginate(25);

        return view('inventory.index', compact('stocks'));
    }
}
