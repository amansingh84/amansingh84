@extends('layouts.app')
@section('content')
<h1>Categories</h1>
<form method="post" action="{{ route('categories.store') }}" class="row">@csrf<input name="name" placeholder="Category name" required><button>Add</button></form>
<table><tr><th>Name</th></tr>@foreach($categories as $item)<tr><td>{{ $item->name }}</td></tr>@endforeach</table>
{{ $categories->links() }}
@endsection
