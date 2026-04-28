<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable = ['invoice_number', 'outlet_id', 'customer_id', 'user_id', 'sale_date', 'subtotal', 'discount', 'tax', 'total', 'notes'];
    protected $casts = ['sale_date' => 'datetime', 'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'tax' => 'decimal:2', 'total' => 'decimal:2'];

    public function items(): HasMany { return $this->hasMany(SaleItem::class); }
    public function outlet(): BelongsTo { return $this->belongsTo(Outlet::class); }
}
