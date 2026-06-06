@extends('layouts.app')

@section('title', 'Purchase Orders')
@section('page-title', 'Purchase Orders')

@section('page-actions')
<a href="{{ route('purchasing.orders.create') }}" class="btn btn-primary">
    <i class="ti ti-plus me-1"></i>Buat PO
</a>
@endsection

@section('content')
{{-- Filter --}}
<div class="card anim-fadein mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-auto flex-grow-1">
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control" placeholder="Cari no. PO atau vendor...">
            </div>
            <div class="col-auto">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="draft"     @selected(request('status') === 'draft')>Draft</option>
                    <option value="confirmed" @selected(request('status') === 'confirmed')>Confirmed</option>
                    <option value="received"  @selected(request('status') === 'received')>Received</option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-secondary" type="submit">
                    <i class="ti ti-search me-1"></i>Filter
                </button>
                @if(request()->anyFilled(['search', 'status']))
                <a href="{{ route('purchasing.orders.index') }}" class="btn btn-ghost-secondary ms-1">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="card anim-fadein" style="animation-delay:50ms">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>No. PO</th>
                    <th>Vendor</th>
                    <th>Tgl. Order</th>
                    <th>Est. Terima</th>
                    <th class="text-end">Grand Total</th>
                    <th>Status PO</th>
                    <th>Pembayaran</th>
                    <th class="w-1"></th>
                </tr>
            </thead>
            <tbody class="anim-stagger">
                @forelse($orders as $order)
                <tr>
                    <td>
                        <a href="{{ route('purchasing.orders.show', $order) }}" class="fw-bold text-decoration-none">
                            {{ $order->po_number }}
                        </a>
                    </td>
                    <td>{{ $order->vendor->name ?? '-' }}</td>
                    <td class="text-muted small">{{ $order->order_date->format('d M Y') }}</td>
                    <td class="text-muted small">
                        {{ $order->expected_date ? $order->expected_date->format('d M Y') : '-' }}
                    </td>
                    <td class="text-end fw-bold">
                        Rp {{ number_format($order->grand_total, 0, ',', '.') }}
                    </td>
                    <td>
                        <span class="badge bg-{{ $order->statusBadge() }}-lt">
                            {{ $order->statusLabel() }}
                        </span>
                    </td>
                    <td>
                        @if($order->status === 'received')
                            @php
                                $p = match($order->payment_status) {
                                    'invoiced' => ['blue',    'Diinvoice'],
                                    'paid'     => ['success', 'Lunas'],
                                    default    => ['warning', 'Belum Invoice'],
                                };
                            @endphp
                            <span class="badge bg-{{ $p[0] }}-lt">{{ $p[1] }}</span>
                        @else
                            <span class="text-muted small">-</span>
                        @endif
                    </td>
                    <td>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-ghost-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="ti ti-dots-vertical"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <a href="{{ route('purchasing.orders.show', $order) }}" class="dropdown-item">
                                    <i class="ti ti-eye me-2"></i>Detail
                                </a>
                                @if($order->canEdit())
                                <a href="{{ route('purchasing.orders.edit', $order) }}" class="dropdown-item">
                                    <i class="ti ti-edit me-2"></i>Edit
                                </a>
                                @endif
                                @if($order->canConfirm())
                                <form action="{{ route('purchasing.orders.confirm', $order) }}" method="POST">
                                    @csrf
                                    <button class="dropdown-item text-blue">
                                        <i class="ti ti-check me-2"></i>Konfirmasi
                                    </button>
                                </form>
                                @endif
                                @if($order->canReceive())
                                <form action="{{ route('purchasing.orders.receive', $order) }}" method="POST">
                                    @csrf
                                    <button class="dropdown-item text-success">
                                        <i class="ti ti-package me-2"></i>Terima Barang
                                    </button>
                                </form>
                                @endif
                                @if($order->canCancel())
                                <div class="dropdown-divider"></div>
                                <form action="{{ route('purchasing.orders.cancel', $order) }}" method="POST"
                                      onsubmit="return confirm('Batalkan PO {{ $order->po_number }}?')">
                                    @csrf
                                    <button class="dropdown-item text-danger">
                                        <i class="ti ti-x me-2"></i>Batalkan
                                    </button>
                                </form>
                                @endif
                                @if($order->status === 'draft')
                                <form action="{{ route('purchasing.orders.destroy', $order) }}" method="POST"
                                      onsubmit="return confirm('Hapus PO {{ $order->po_number }}?')">
                                    @csrf @method('DELETE')
                                    <button class="dropdown-item text-danger">
                                        <i class="ti ti-trash me-2"></i>Hapus
                                    </button>
                                </form>
                                @endif
                            </div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-5">
                        <i class="ti ti-file-invoice mb-2" style="font-size:2rem;display:block"></i>
                        Belum ada Purchase Order. <a href="{{ route('purchasing.orders.create') }}">Buat PO pertama.</a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())
    <div class="card-footer d-flex justify-content-between align-items-center">
        <div class="text-muted small">
            Menampilkan {{ $orders->firstItem() }}–{{ $orders->lastItem() }} dari {{ $orders->total() }} PO
        </div>
        {{ $orders->links() }}
    </div>
    @endif
</div>
@endsection
