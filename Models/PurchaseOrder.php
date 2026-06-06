<?php

namespace Plugins\purchasing\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    protected $table    = 'purchase_orders';
    protected $fillable = [
        'po_number', 'vendor_id', 'order_date', 'expected_date',
        'status', 'notes', 'subtotal', 'tax_total', 'grand_total', 'created_by',
        'payment_status', // diupdate otomatis via event dari Accounting
    ];
    protected $casts = ['order_date' => 'date', 'expected_date' => 'date'];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public static function generateNumber(): string
    {
        $year  = date('Y');
        $count = static::whereYear('created_at', $year)->count();
        return 'PO-' . $year . '-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }

    // Mengembalikan warna Tabler untuk badge -lt (light variant)
    public function statusBadge(): string
    {
        return match ($this->status) {
            'confirmed'  => 'blue',
            'received'   => 'success',
            'cancelled'  => 'danger',
            default      => 'secondary',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'draft'     => 'Draft',
            'confirmed' => 'Confirmed',
            'received'  => 'Received',
            'cancelled' => 'Cancelled',
            default     => ucfirst($this->status),
        };
    }

    public function canEdit(): bool
    {
        return $this->status === 'draft';
    }

    public function canConfirm(): bool
    {
        return $this->status === 'draft';
    }

    public function canReceive(): bool
    {
        return $this->status === 'confirmed';
    }

    public function canCancel(): bool
    {
        return in_array($this->status, ['draft', 'confirmed']);
    }
}
