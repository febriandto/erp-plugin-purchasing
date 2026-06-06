<?php

namespace Plugins\purchasing\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Plugins\purchasing\Events\PurchaseOrderReceived;
use Plugins\purchasing\Models\PurchaseOrder;
use Plugins\purchasing\Models\PurchaseOrderItem;
use Plugins\purchasing\Models\Vendor;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = PurchaseOrder::with('vendor')
            ->when($request->search, fn($q, $s) =>
                $q->where('po_number', 'like', "%$s%")
                  ->orWhereHas('vendor', fn($vq) => $vq->where('name', 'like', "%$s%")))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('purchasing::purchase-orders.index', compact('orders'));
    }

    public function create()
    {
        $vendors  = Vendor::where('is_active', true)->orderBy('name')->get();
        $poNumber = PurchaseOrder::generateNumber();
        return view('purchasing::purchase-orders.create', compact('vendors', 'poNumber'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'vendor_id'        => 'required|exists:vendors,id',
            'order_date'       => 'required|date',
            'expected_date'    => 'nullable|date|after_or_equal:order_date',
            'notes'            => 'nullable|string',
            'items'            => 'required|array|min:1',
            'items.*.item_name'  => 'required|string|max:255',
            'items.*.qty'        => 'required|numeric|min:0.01',
            'items.*.uom'        => 'required|string|max:20',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate'   => 'nullable|numeric|min:0|max:100',
        ]);

        $po = PurchaseOrder::create([
            'po_number'     => PurchaseOrder::generateNumber(),
            'vendor_id'     => $request->vendor_id,
            'order_date'    => $request->order_date,
            'expected_date' => $request->expected_date,
            'status'        => 'draft',
            'notes'         => $request->notes,
            'subtotal'      => 0,
            'tax_total'     => 0,
            'grand_total'   => 0,
            'created_by'    => auth()->id(),
        ]);

        $this->syncItems($po, $request->items);

        return redirect()->route('purchasing.orders.show', $po)
            ->with('success', "Purchase Order {$po->po_number} berhasil dibuat.");
    }

    public function show(PurchaseOrder $order)
    {
        $order->load(['vendor', 'items', 'creator']);
        return view('purchasing::purchase-orders.show', compact('order'));
    }

    public function edit(PurchaseOrder $order)
    {
        if (! $order->canEdit()) {
            return back()->with('error', 'Hanya PO berstatus Draft yang bisa diedit.');
        }

        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();
        $order->load('items');
        return view('purchasing::purchase-orders.edit', compact('order', 'vendors'));
    }

    public function update(Request $request, PurchaseOrder $order)
    {
        if (! $order->canEdit()) {
            return back()->with('error', 'Hanya PO berstatus Draft yang bisa diedit.');
        }

        $request->validate([
            'vendor_id'        => 'required|exists:vendors,id',
            'order_date'       => 'required|date',
            'expected_date'    => 'nullable|date|after_or_equal:order_date',
            'notes'            => 'nullable|string',
            'items'            => 'required|array|min:1',
            'items.*.item_name'  => 'required|string|max:255',
            'items.*.qty'        => 'required|numeric|min:0.01',
            'items.*.uom'        => 'required|string|max:20',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate'   => 'nullable|numeric|min:0|max:100',
        ]);

        $order->update([
            'vendor_id'     => $request->vendor_id,
            'order_date'    => $request->order_date,
            'expected_date' => $request->expected_date,
            'notes'         => $request->notes,
        ]);

        $order->items()->delete();
        $this->syncItems($order, $request->items);

        return redirect()->route('purchasing.orders.show', $order)
            ->with('success', "Purchase Order <strong>{$order->po_number}</strong> berhasil diupdate.");
    }

    public function confirm(PurchaseOrder $order)
    {
        if (! $order->canConfirm()) {
            return back()->with('error', 'PO tidak dapat dikonfirmasi.');
        }
        $order->update(['status' => 'confirmed']);
        return back()->with('success', "PO {$order->po_number} berhasil dikonfirmasi.");
    }

    public function receive(PurchaseOrder $order)
    {
        if (! $order->canReceive()) {
            return back()->with('error', 'PO tidak dapat di-receive.');
        }

        $order->update(['status' => 'received']);

        // Fire event PurchaseOrderReceived.
        // Purchasing tidak perlu tahu siapa yang mendengarkan event ini.
        // Accounting plugin (kalau aktif) akan otomatis mendengar dan membuat AP Invoice.
        // Kalau Accounting tidak diinstall, Event::dispatch() tetap jalan — hanya tidak ada
        // listener yang terdaftar, jadi tidak ada yang terjadi. Aman.
        Event::dispatch(new PurchaseOrderReceived($order));

        return back()->with('success', "PO {$order->po_number} ditandai sudah diterima.");
    }

    public function cancel(PurchaseOrder $order)
    {
        if (! $order->canCancel()) {
            return back()->with('error', 'PO tidak dapat dibatalkan.');
        }
        $order->update(['status' => 'cancelled']);
        return back()->with('success', "PO {$order->po_number} berhasil dibatalkan.");
    }

    public function destroy(PurchaseOrder $order)
    {
        if ($order->status !== 'draft') {
            return back()->with('error', 'Hanya PO berstatus Draft yang bisa dihapus.');
        }
        $order->delete();
        return redirect()->route('purchasing.orders.index')
            ->with('success', 'Purchase Order berhasil dihapus.');
    }

    private function syncItems(PurchaseOrder $po, array $items): void
    {
        $subtotal = 0;
        $taxTotal = 0;

        foreach ($items as $item) {
            $taxRate   = (float) ($item['tax_rate'] ?? 0);
            $itemSub   = (float) $item['qty'] * (float) $item['unit_price'];
            $itemTax   = $itemSub * $taxRate / 100;

            PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'item_name'         => $item['item_name'],
                'description'       => $item['description'] ?? null,
                'qty'               => $item['qty'],
                'uom'               => $item['uom'],
                'unit_price'        => $item['unit_price'],
                'tax_rate'          => $taxRate,
                'tax_amount'        => $itemTax,
                'subtotal'          => $itemSub,
            ]);

            $subtotal += $itemSub;
            $taxTotal += $itemTax;
        }

        $po->update([
            'subtotal'    => $subtotal,
            'tax_total'   => $taxTotal,
            'grand_total' => $subtotal + $taxTotal,
        ]);
    }
}
