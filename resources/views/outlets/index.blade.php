@extends('layouts.app')
@section('content')
<h1>Outlets</h1>
<form method="get" class="row"><input name="search" placeholder="Search outlet" value="{{ request('search') }}"><button>Search</button></form>
<form method="post" action="{{ route('outlets.store') }}" class="row" style="margin:8px 0">@csrf
    <input name="name" placeholder="Outlet name" required>
    <input name="code" placeholder="Code" required>
    <input name="city" placeholder="City" required>
    <input name="state" placeholder="State" required>
    <button>Add</button>
</form>
<table><tr><th>Name</th><th>Code</th><th>City</th><th>Main</th></tr>
@foreach($outlets as $outlet)<tr><td>{{ $outlet->name }}</td><td>{{ $outlet->code }}</td><td>{{ $outlet->city }}</td><td>{{ $outlet->is_main ? 'Yes':'No' }}</td></tr>@endforeach
</table>
{{ $outlets->links() }}
@endsection
