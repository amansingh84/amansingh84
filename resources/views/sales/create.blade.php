@extends('layouts.app')
@section('content')
<h1>New Sale Entry</h1>
<form method="post" action="{{ route('sales.store') }}">@csrf
<div class="row">
<select name="outlet_id">@foreach($outlets as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select>
<input name="customer_name" placeholder="Customer name (optional)">
<input name="customer_phone" placeholder="Phone">
</div>
<p>Add one item line for MVP:</p>
<div class="row">
<select name="item_stock_id[]">@foreach($stocks as $stock)<option value="{{ $stock->id }}">{{ $stock->variant->product->name }} - {{ $stock->variant->size }}/{{ $stock->variant->color }} ({{ $stock->quantity }})</option>@endforeach</select>
<input name="quantity[]" type="number" min="1" value="1">
</div>
<button style="margin-top:8px">Save Sale</button>
</form>
@endsection
