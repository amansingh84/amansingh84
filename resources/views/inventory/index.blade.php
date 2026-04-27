@extends('layouts.app')
@section('content')
<h1>Outlet-wise Inventory</h1>
<table><tr><th>Outlet</th><th>Product</th><th>Variant</th><th>Qty</th></tr>
@foreach($stocks as $stock)
<tr>
<td>{{ $stock->outlet->name }}</td>
<td>{{ $stock->variant->product->name }}</td>
<td>{{ $stock->variant->size }} / {{ $stock->variant->color }}</td>
<td>{{ $stock->quantity }}</td>
</tr>
@endforeach
</table>
{{ $stocks->links() }}
@endsection
