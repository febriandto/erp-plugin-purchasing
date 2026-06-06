@extends('layouts.app')

@section('title', $order->po_number)
@section('page-title', $order->po_number)

@section('page-actions')
<div class="d-flex gap-2">
    @if($order->canEdit())
    <a href="{{ route('purchasing.orders.edit', $order) }}" class="btn btn-outline-secondary">
        <i class="ti ti-edit me-1"></i>Edit
    </a>
    @endif

    @if($order->canConfirm())
    <form action="{{ route('purchasing.orders.confirm', $order) }}" method="POST"
          x-data="{ loading: false }" @submit="loading = true">
        @csrf
        <button type="submit" class="btn btn-blue">
            <span x-show="!loading"><i class="ti ti-check me-1"></i>Konfirmasi</span>
            <span x-show="loading" x-cloak><span class="spinner-border spinner-border-sm me-1"></span>Proses...</span>
        </button>
    </form>
    @endif

    @if($order->canReceive())
    <form action="{{ route('purchasing.orders.receive', $order) }}" method="POST"
          x-data="{ loading: false }" @submit="loading = true"
          onsubmit="if(!confirm('Tandai semua barang sudah diterima?')) return false;">
        @csrf
        <button type="submit" class="btn btn-success">
            <span x-show="!loading"><i class="ti ti-package me-1"></i>Terima Barang</span>
            <span x-show="loading" x-cloak><span class="spinner-border spinner-border-sm me-1"></span>Proses...</span>
        </button>
    </form>
    @endif

    @if($order->canCancel())
    <form action="{{ route('purchasing.orders.cancel', $order) }}" method="POST"
          x-data="{ loading: false }" @submit="loading = true"
          onsubmit="if(!confirm('Batalkan PO ini?')) return false;">
        @csrf
        <button type="submit" class="btn btn-outline-danger">
            <span x-show="!loading"><i class="ti ti-x me-1"></i>Batalkan</span>
            <span x-show="loading" x-cloak><span class="spinner-border spinner-border-sm me-1"></span>Proses...</span>
        </button>
    </form>
    @endif

    <button onclick="window.print()" class="btn btn-outline-secondary d-print-none">
        <i class="ti ti-printer me-1"></i>Print
    </button>
</div>
@endsection

@section('content')
<div class="anim-fadein">

    {{-- Status bar --}}
    @php
        [$statusColor, $statusIcon] = match($order->status) {
            'draft'     => ['secondary', 'ti-pencil'],
            'confirmed' => ['blue',      'ti-check'],
            'received'  => ['success',   'ti-package'],
            'cancelled' => ['danger',    'ti-x'],
            default     => ['secondary', 'ti-circle'],
        };
        $payBadge = match($order->payment_status) {
            'invoiced' => ['blue',    'ti-file-invoice', 'Sudah Diinvoice'],
            'paid'     => ['success', 'ti-circle-check', 'Lunas'],
            default    => ['warning', 'ti-clock',        'Belum Diinvoice'],
        };
    @endphp
    <div class="card mb-3">
        <div class="card-body py-2">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                {{-- Status PO --}}
                <span class="badge bg-{{ $statusColor }}-lt text-{{ $statusColor }} px-3 py-2">
                    <i class="ti {{ $statusIcon }} me-1"></i>{{ $order->statusLabel() }}
                </span>

                {{-- Payment status — hanya tampil saat PO received, diupdate otomatis via event Accounting --}}
                @if($order->status === 'received')
                <span class="badge bg-{{ $payBadge[0] }}-lt text-{{ $payBadge[0] }} px-3 py-2">
                    <i class="ti {{ $payBadge[1] }} me-1"></i>{{ $payBadge[2] }}
                </span>
                @endif

                <div class="vr d-none d-md-block"></div>

                <div class="d-flex gap-4 text-muted small flex-wrap">
                    <span><i class="ti ti-calendar me-1"></i>Order: {{ $order->order_date->format('d M Y') }}</span>
                    @if($order->expected_date)
                    <span><i class="ti ti-truck me-1"></i>Est. Tiba: {{ $order->expected_date->format('d M Y') }}</span>
                    @endif
                    <span><i class="ti ti-user me-1"></i>{{ $order->creator->name ?? '-' }}</span>
                    <span><i class="ti ti-clock me-1"></i>{{ $order->created_at->format('d M Y H:i') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        {{-- Vendor Info --}}
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><h3 class="card-title">Vendor</h3></div>
                <div class="card-body">
                    <div class="fw-bold fs-5">{{ $order->vendor->name }}</div>
                    <div class="text-muted small mb-2">{{ $order->vendor->code }}</div>
                    @if($order->vendor->contact_person)
                    <div><i class="ti ti-user me-1 text-muted"></i>{{ $order->vendor->contact_person }}</div>
                    @endif
                    @if($order->vendor->email)
                    <div><i class="ti ti-mail me-1 text-muted"></i>{{ $order->vendor->email }}</div>
                    @endif
                    @if($order->vendor->phone)
                    <div><i class="ti ti-phone me-1 text-muted"></i>{{ $order->vendor->phone }}</div>
                    @endif
                    @if($order->vendor->address)
                    <div class="mt-2 text-muted small">{{ $order->vendor->address }}</div>
                    @endif
                    @if($order->vendor->npwp)
                    <div class="mt-1 small"><span class="text-muted">NPWP:</span> {{ $order->vendor->npwp }}</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- PO Summary --}}
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><h3 class="card-title">Ringkasan</h3></div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted ps-0">No. PO</td>
                            <td class="fw-bold text-end pe-0">{{ $order->po_number }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0">Jumlah Item</td>
                            <td class="text-end pe-0">{{ $order->items->count() }} item</td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0">Subtotal</td>
                            <td class="text-end pe-0">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0">Total Pajak</td>
                            <td class="text-end pe-0">Rp {{ number_format($order->tax_total, 0, ',', '.') }}</td>
                        </tr>
                        <tr class="border-top">
                            <td class="fw-bold ps-0 pt-2">Grand Total</td>
                            <td class="fw-bold text-end text-primary fs-4 pe-0 pt-2">
                                Rp {{ number_format($order->grand_total, 0, ',', '.') }}
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Notes --}}
    @if($order->notes)
    <div class="card mb-3">
        <div class="card-body">
            <div class="text-muted small mb-1">Catatan</div>
            <div>{{ $order->notes }}</div>
        </div>
    </div>
    @endif

    {{-- Items Table --}}
    <div class="card">
        <div class="card-header"><h3 class="card-title">Item Pembelian</h3></div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width:40px">#</th>
                        <th>Nama Item</th>
                        <th>Deskripsi</th>
                        <th class="text-center">Qty</th>
                        <th class="text-center">Satuan</th>
                        <th class="text-end">Harga Satuan</th>
                        <th class="text-center">Pajak</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $i => $item)
                    <tr>
                        <td class="text-center text-muted">{{ $i + 1 }}</td>
                        <td class="fw-medium">{{ $item->item_name }}</td>
                        <td class="text-muted small">{{ $item->description ?? '-' }}</td>
                        <td class="text-center">{{ number_format($item->qty, 2, ',', '.') }}</td>
                        <td class="text-center text-muted">{{ $item->uom }}</td>
                        <td class="text-end">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                        <td class="text-center text-muted">{{ $item->tax_rate > 0 ? $item->tax_rate . '%' : '-' }}</td>
                        <td class="text-end fw-medium">Rp {{ number_format($item->subtotal + $item->tax_amount, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <td colspan="7" class="text-end text-muted">Subtotal</td>
                        <td class="text-end">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="7" class="text-end text-muted">Total Pajak</td>
                        <td class="text-end">Rp {{ number_format($order->tax_total, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="7" class="text-end fw-bold">Grand Total</td>
                        <td class="text-end fw-bold text-primary">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

</div>
@endsection
