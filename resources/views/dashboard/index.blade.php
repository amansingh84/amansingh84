@extends('layouts.app')
@section('content')
<h1>Admin Dashboard</h1>
<div class="grid">
    <div class="card"><strong>Outlets</strong><div>{{ $outletCount }}</div></div>
    <div class="card"><strong>Products</strong><div>{{ $productCount }}</div></div>
    <div class="card"><strong>Today's Sales</strong><div>₹{{ number_format($todaySales,2) }}</div></div>
    <div class="card"><strong>Total Units in Stock</strong><div>{{ $stockUnits }}</div></div>
</div>
@endsection
