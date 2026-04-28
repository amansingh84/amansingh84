@extends('layouts.app')
@section('content')
<h1>Sales</h1>
<a href="{{ route('sales.create') }}">Create Sale</a>
<table><tr><th>Invoice</th><th>Outlet</th><th>Date</th><th>Total</th></tr>
@foreach($sales as $sale)<tr><td>{{ $sale->invoice_number }}</td><td>{{ $sale->outlet_id }}</td><td>{{ $sale->sale_date }}</td><td>{{ $sale->total }}</td></tr>@endforeach
</table>
{{ $sales->links() }}
@endsection
