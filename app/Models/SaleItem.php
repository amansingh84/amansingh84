<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    protected $fillable = ['sale_id', 'product_variant_id', 'quantity', 'unit_price', 'line_total'];
    protected $casts = ['unit_price' => 'decimal:2', 'line_total' => 'decimal:2'];
}
