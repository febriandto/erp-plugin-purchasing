<?php

namespace Plugins\purchasing\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    protected $table    = 'purchase_order_items';
    protected $fillable = [
        'purchase_order_id', 'item_name', 'description',
        'qty', 'uom', 'unit_price', 'tax_rate', 'tax_amount', 'subtotal',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
