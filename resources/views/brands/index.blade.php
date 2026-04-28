@extends('layouts.app')
@section('content')
<h1>Brands</h1>
<form method="post" action="{{ route('brands.store') }}" class="row">@csrf<input name="name" placeholder="Brand name" required><button>Add</button></form>
<table><tr><th>Name</th></tr>@foreach($brands as $item)<tr><td>{{ $item->name }}</td></tr>@endforeach</table>
{{ $brands->links() }}
@endsection
