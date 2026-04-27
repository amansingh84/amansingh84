@extends('layouts.app')
@section('content')
<h1>Daily Sales Report</h1>
<table><tr><th>Date</th><th>Total</th></tr>@foreach($rows as $row)<tr><td>{{ $row->day }}</td><td>{{ $row->total }}</td></tr>@endforeach</table>
@endsection
