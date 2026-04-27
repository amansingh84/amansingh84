@extends('layouts.app')
@section('content')
<h1>Outlet Stock Report</h1>
<table><tr><th>Outlet</th><th>Units</th></tr>@foreach($rows as $row)<tr><td>{{ $row->outlet->name }}</td><td>{{ $row->units }}</td></tr>@endforeach</table>
@endsection
