<?php

namespace Plugins\purchasing\Models;

use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    protected $table    = 'vendors';
    protected $fillable = ['code', 'name', 'contact_person', 'email', 'phone', 'address', 'npwp', 'is_active'];
    protected $casts    = ['is_active' => 'boolean'];

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public static function generateCode(): string
    {
        $last = static::max('id') ?? 0;
        return 'VND-' . str_pad($last + 1, 4, '0', STR_PAD_LEFT);
    }
}
