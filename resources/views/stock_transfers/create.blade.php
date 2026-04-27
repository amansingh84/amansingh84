@extends('layouts.app')
@section('content')
<h1>Request Stock Transfer</h1>
<form method="post" action="{{ route('stock-transfers.store') }}">@csrf
<div class="row">
<select name="from_outlet_id">@foreach($outlets as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select>
<select name="to_outlet_id">@foreach($outlets as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select>
<input name="notes" placeholder="Notes">
<button>Request</button>
</div>
</form>
@endsection
