<?php
namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\StockTransfer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StockTransferController extends Controller
{
    public function index(): View
    {
        $transfers = StockTransfer::latest()->paginate(20);
        return view('stock_transfers.index', compact('transfers'));
    }

    public function create(): View
    {
        return view('stock_transfers.create', ['outlets' => Outlet::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_outlet_id' => 'required|different:to_outlet_id|exists:outlets,id',
            'to_outlet_id' => 'required|exists:outlets,id',
            'notes' => 'nullable|string|max:255',
        ]);

        StockTransfer::create([
            ...$data,
            'reference_number' => 'TRF-'.now()->format('YmdHis'),
            'requested_by' => $request->user()->id,
            'status' => 'requested',
            'requested_at' => now(),
        ]);

        return redirect()->route('stock-transfers.index')->with('success', 'Stock transfer requested.');
    }

    public function approve(StockTransfer $stockTransfer): RedirectResponse
    {
        $stockTransfer->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        return back()->with('success', 'Transfer approved.');
    }

    public function receive(StockTransfer $stockTransfer): RedirectResponse
    {
        $stockTransfer->update(['status' => 'received', 'received_by' => auth()->id(), 'received_at' => now()]);
        return back()->with('success', 'Transfer marked as received.');
    }
}
