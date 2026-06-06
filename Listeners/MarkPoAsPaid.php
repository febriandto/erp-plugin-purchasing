<?php

namespace Plugins\purchasing\Listeners;

use Plugins\purchasing\Models\PurchaseOrder;

/**
 * LISTENER: MarkPoAsPaid
 *
 * Mendengarkan event InvoicePaid dari Accounting plugin.
 *
 * Ketika user menandai AP Invoice sebagai "paid" di Accounting,
 * listener ini otomatis mengupdate payment_status PO menjadi 'paid'.
 *
 * Inilah kekuatan event-driven: Accounting tidak perlu tahu tentang
 * PurchaseOrder, dan Purchasing tidak perlu polling Accounting
 * untuk cek status pembayaran. Semuanya reaktif.
 */
class MarkPoAsPaid
{
    public function handle(object $event): void
    {
        // Cek: apakah invoice ini memang berasal dari PO?
        if (($event->invoice->source_type ?? null) !== 'purchase_order') {
            return;
        }

        $po = PurchaseOrder::find($event->invoice->source_id);

        if (! $po) {
            return;
        }

        $po->update(['payment_status' => 'paid']);
    }
}
