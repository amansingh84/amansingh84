<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    protected $fillable = ['product_id', 'size', 'color', 'variant_code', 'purchase_price', 'selling_price', 'low_stock_threshold', 'is_active'];
    protected $casts = ['purchase_price' => 'decimal:2', 'selling_price' => 'decimal:2', 'is_active' => 'boolean'];

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function stocks(): HasMany { return $this->hasMany(InventoryStock::class); }
}
