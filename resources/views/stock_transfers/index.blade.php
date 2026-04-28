@extends('layouts.app')
@section('content')
<h1>Stock Transfers</h1>
<a href="{{ route('stock-transfers.create') }}">Create Request</a>
<table><tr><th>Reference</th><th>Status</th><th>Requested At</th><th>Action</th></tr>
@foreach($transfers as $transfer)
<tr>
<td>{{ $transfer->reference_number }}</td><td>{{ $transfer->status }}</td><td>{{ $transfer->requested_at }}</td>
<td>
@if($transfer->status==='requested')
<form method="post" action="{{ route('stock-transfers.approve', $transfer) }}">@csrf<button>Approve</button></form>
@endif
@if($transfer->status==='approved')
<form method="post" action="{{ route('stock-transfers.receive', $transfer) }}">@csrf<button>Receive</button></form>
@endif
</td>
</tr>
@endforeach
</table>
{{ $transfers->links() }}
@endsection
