@extends('layouts.app')
@section('content')
<h1>Products</h1>
<form method="post" action="{{ route('products.store') }}">@csrf
<div class="row">
<input name="name" placeholder="Product name" required>
<input name="sku" placeholder="SKU" required>
<select name="category_id">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
<select name="brand_id">@foreach($brands as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select>
</div>
<div class="row" style="margin-top:8px">
<input name="variant_size[]" placeholder="Size e.g. M" required>
<input name="variant_color[]" placeholder="Color" required>
<input name="purchase_price[]" placeholder="Purchase" required>
<input name="selling_price[]" placeholder="Selling" required>
</div>
<button style="margin-top:8px">Save Product</button>
</form>
<table><tr><th>Name</th><th>SKU</th><th>Variants</th></tr>
@foreach($products as $p)<tr><td>{{ $p->name }}</td><td>{{ $p->sku }}</td><td>{{ $p->variants->count() }}</td></tr>@endforeach
</table>
{{ $products->links() }}
@endsection
