@extends('layouts.app')

@section('title', 'Vendors')
@section('page-title', 'Vendors')

@section('page-actions')
<a href="{{ route('purchasing.vendors.create') }}" class="btn btn-primary">
    <i class="ti ti-plus me-1"></i>Tambah Vendor
</a>
@endsection

@section('content')
{{-- Filter bar --}}
<div class="card anim-fadein mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-auto flex-grow-1">
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control" placeholder="Cari nama / kode vendor...">
            </div>
            <div class="col-auto">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="1" @selected(request('status') === '1')>Aktif</option>
                    <option value="0" @selected(request('status') === '0')>Nonaktif</option>
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-secondary" type="submit">
                    <i class="ti ti-search me-1"></i>Filter
                </button>
                @if(request()->anyFilled(['search', 'status']))
                <a href="{{ route('purchasing.vendors.index') }}" class="btn btn-ghost-secondary ms-1">Reset</a>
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
                    <th>Kode</th>
                    <th>Nama Vendor</th>
                    <th>Kontak</th>
                    <th>Email / Phone</th>
                    <th>Status</th>
                    <th>PO</th>
                    <th class="w-1"></th>
                </tr>
            </thead>
            <tbody class="anim-stagger">
                @forelse($vendors as $vendor)
                <tr>
                    <td class="text-muted small fw-bold">{{ $vendor->code }}</td>
                    <td>
                        <div class="fw-medium">{{ $vendor->name }}</div>
                        @if($vendor->address)
                        <div class="text-muted small text-truncate" style="max-width:200px">{{ $vendor->address }}</div>
                        @endif
                    </td>
                    <td>{{ $vendor->contact_person ?? '-' }}</td>
                    <td>
                        @if($vendor->email)
                        <div class="small"><i class="ti ti-mail me-1 text-muted"></i>{{ $vendor->email }}</div>
                        @endif
                        @if($vendor->phone)
                        <div class="small"><i class="ti ti-phone me-1 text-muted"></i>{{ $vendor->phone }}</div>
                        @endif
                        @if(!$vendor->email && !$vendor->phone)-@endif
                    </td>
                    <td>
                        @if($vendor->is_active)
                        <span class="badge bg-success-lt">Aktif</span>
                        @else
                        <span class="badge bg-secondary-lt">Nonaktif</span>
                        @endif
                    </td>
                    <td class="text-muted small">{{ $vendor->purchaseOrders()->count() }} PO</td>
                    <td>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-ghost-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="ti ti-dots-vertical"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <a href="{{ route('purchasing.vendors.edit', $vendor) }}" class="dropdown-item">
                                    <i class="ti ti-edit me-2"></i>Edit
                                </a>
                                <a href="{{ route('purchasing.orders.index', ['vendor_id' => $vendor->id]) }}" class="dropdown-item">
                                    <i class="ti ti-file-invoice me-2"></i>Lihat PO
                                </a>
                                <div class="dropdown-divider"></div>
                                <form action="{{ route('purchasing.vendors.destroy', $vendor) }}" method="POST"
                                      onsubmit="return confirm('Hapus vendor {{ addslashes($vendor->name) }}?')">
                                    @csrf @method('DELETE')
                                    <button class="dropdown-item text-danger">
                                        <i class="ti ti-trash me-2"></i>Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-5">
                        <i class="ti ti-building-store mb-2" style="font-size:2rem;display:block"></i>
                        Belum ada vendor. <a href="{{ route('purchasing.vendors.create') }}">Tambah vendor pertama.</a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($vendors->hasPages())
    <div class="card-footer d-flex justify-content-between align-items-center">
        <div class="text-muted small">
            Menampilkan {{ $vendors->firstItem() }}–{{ $vendors->lastItem() }} dari {{ $vendors->total() }} vendor
        </div>
        {{ $vendors->links() }}
    </div>
    @endif
</div>
@endsection
