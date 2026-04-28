<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Clothing MVP') }}</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f4f6f9;margin:0}
        nav{background:#1f2937;color:white;padding:12px 18px;display:flex;gap:16px;flex-wrap:wrap}
        nav a{color:white;text-decoration:none;font-weight:600}
        .container{max-width:1200px;margin:24px auto;background:white;padding:20px;border-radius:8px}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
        .card{background:#eef2ff;padding:14px;border-radius:8px}
        table{width:100%;border-collapse:collapse}
        td,th{border-bottom:1px solid #ddd;padding:10px;text-align:left}
        .row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
        input,select,button{padding:8px}
    </style>
</head>
<body>
<nav>
    <a href="{{ route('dashboard') }}">Dashboard</a>
    <a href="{{ route('outlets.index') }}">Outlets</a>
    <a href="{{ route('categories.index') }}">Categories</a>
    <a href="{{ route('brands.index') }}">Brands</a>
    <a href="{{ route('products.index') }}">Products</a>
    <a href="{{ route('inventory.index') }}">Inventory</a>
    <a href="{{ route('stock-transfers.index') }}">Stock Transfers</a>
    <a href="{{ route('sales.index') }}">Sales</a>
</nav>
<div class="container">
    @if(session('success'))<p style="color:green">{{ session('success') }}</p>@endif
    @yield('content')
</div>
</body>
</html>
