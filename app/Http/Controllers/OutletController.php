<?php
namespace App\Http\Controllers;

use App\Models\Outlet;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OutletController extends Controller
{
    public function index(Request $request): View
    {
        $outlets = Outlet::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('outlets.index', compact('outlets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'code' => 'required|string|max:20|unique:outlets,code',
            'city' => 'required|string|max:80',
            'state' => 'required|string|max:80',
            'address' => 'nullable|string|max:255',
        ]);
        Outlet::create($data);
        return back()->with('success', 'Outlet created successfully.');
    }
}
