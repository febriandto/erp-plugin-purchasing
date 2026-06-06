<?php

namespace Plugins\purchasing\Events;

use Plugins\purchasing\Models\PurchaseOrder;

/**
 * EVENT: PurchaseOrderReceived
 *
 * Event ini di-fire oleh Purchasing plugin ketika barang sudah diterima
 * (status PO berubah menjadi 'received').
 *
 * Analogi sederhana: seperti Purchasing "berteriak" ke seluruh sistem
 * "Hei! PO nomor X sudah diterima!" — siapa pun yang mau dengar, silakan.
 *
 * Plugin lain (misalnya Accounting) bisa "mendengarkan" event ini
 * dan melakukan sesuatu, tanpa Purchasing perlu tahu siapa yang mendengar.
 */
class PurchaseOrderReceived
{
    /**
     * Event membawa data PO yang diterima.
     * Listener yang mendengar event ini akan mendapat akses ke object ini.
     */
    public function __construct(
        public readonly PurchaseOrder $order
    ) {}
}
