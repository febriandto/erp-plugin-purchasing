<?php

namespace Plugins\purchasing\Listeners;

use Plugins\purchasing\Models\PurchaseOrder;

/**
 * LISTENER: MarkPoAsInvoiced
 *
 * Listener ini milik Purchasing plugin, tapi tugasnya "mendengarkan"
 * event yang di-fire oleh Accounting plugin (InvoiceCreated).
 *
 * Ketika Accounting membuat AP Invoice dari sebuah PO,
 * listener ini otomatis mengupdate payment_status PO menjadi 'invoiced'.
 *
 * Catatan penting: Purchasing tidak import class Accounting secara langsung
 * di sini. Class event-nya di-hint lewat type-hint tapi hanya diakses
 * saat runtime (setelah class_exists() sudah dicek di Plugin.php).
 */
class MarkPoAsInvoiced
{
    public function handle(object $event): void
    {
        // $event adalah objek Plugins\accounting\Events\InvoiceCreated
        // yang membawa data Invoice yang baru dibuat.

        // Kita hanya peduli dengan invoice yang bersumber dari Purchase Order.
        // source_type di-set oleh Accounting saat membuat AP invoice.
        if (($event->invoice->source_type ?? null) !== 'purchase_order') {
            return;
        }

        // Cari PO berdasarkan source_id yang di-set Accounting
        $po = PurchaseOrder::find($event->invoice->source_id);

        if (! $po) {
            return;
        }

        // Update payment_status PO — hanya jika masih 'unpaid'
        // supaya tidak overwrite status 'paid' yang sudah tercatat
        if ($po->payment_status === 'unpaid') {
            $po->update(['payment_status' => 'invoiced']);
        }
    }
}
