@extends('layouts.app')
@section('content')
<h1>Low Stock Report</h1>
<table><tr><th>Outlet</th><th>Product</th><th>Variant</th><th>Qty</th></tr>
@foreach($rows as $row)<tr><td>{{ $row->outlet->name }}</td><td>{{ $row->variant->product->name }}</td><td>{{ $row->variant->size }}/{{ $row->variant->color }}</td><td>{{ $row->quantity }}</td></tr>@endforeach
</table>
@endsection
