@extends('layouts.app')
@section('content')
<h1>Monthly Sales Report</h1>
<table><tr><th>Month</th><th>Total</th></tr>@foreach($rows as $row)<tr><td>{{ $row->month }}</td><td>{{ $row->total }}</td></tr>@endforeach</table>
@endsection
