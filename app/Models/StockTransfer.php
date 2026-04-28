<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransfer extends Model
{
    protected $fillable = ['reference_number', 'from_outlet_id', 'to_outlet_id', 'requested_by', 'approved_by', 'received_by', 'status', 'requested_at', 'approved_at', 'received_at', 'notes'];

    public function items(): HasMany { return $this->hasMany(StockTransferItem::class); }
}
