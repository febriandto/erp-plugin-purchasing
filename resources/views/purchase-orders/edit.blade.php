@extends('layouts.app')

@section('title', 'Edit ' . $order->po_number)
@section('page-title', 'Edit ' . $order->po_number)

@section('content')
<form action="{{ route('purchasing.orders.update', $order) }}" method="POST"
      x-data="poEditForm({{ json_encode($order->items->map(fn($i) => [
          'item_name'   => $i->item_name,
          'description' => $i->description ?? '',
          'qty'         => (float) $i->qty,
          'uom'         => $i->uom,
          'unit_price'  => (float) $i->unit_price,
          'tax_rate'    => (float) $i->tax_rate,
      ])) }})" @submit.prevent="submitForm">
    @csrf @method('PUT')

    <div class="row g-3 anim-fadein mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header"><h3 class="card-title">Informasi PO</h3></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">No. PO</label>
                            <input type="text" class="form-control bg-light" value="{{ $order->po_number }}" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Vendor</label>
                            <select name="vendor_id" class="form-select @error('vendor_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Vendor --</option>
                                @foreach($vendors as $vendor)
                                <option value="{{ $vendor->id }}"
                                        @selected(old('vendor_id', $order->vendor_id) == $vendor->id)>
                                    {{ $vendor->name }} ({{ $vendor->code }})
                                </option>
                                @endforeach
                            </select>
                            @error('vendor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Tanggal Order</label>
                            <input type="date" name="order_date"
                                   value="{{ old('order_date', $order->order_date->format('Y-m-d')) }}"
                                   class="form-control @error('order_date') is-invalid @enderror" required>
                            @error('order_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Estimasi Tiba</label>
                            <input type="date" name="expected_date"
                                   value="{{ old('expected_date', optional($order->expected_date)->format('Y-m-d')) }}"
                                   class="form-control @error('expected_date') is-invalid @enderror">
                            @error('expected_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label">Catatan</label>
                            <textarea name="notes" rows="2" class="form-control">{{ old('notes', $order->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><h3 class="card-title">Ringkasan</h3></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span x-text="formatRp(grandSubtotal())"></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Pajak</span>
                        <span x-text="formatRp(grandTax())"></span>
                    </div>
                    <div class="border-top pt-2 d-flex justify-content-between">
                        <span class="fw-bold">Grand Total</span>
                        <span class="fw-bold fs-4 text-primary" x-text="formatRp(grandTotal())"></span>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary w-100" :disabled="loading">
                        <span x-show="!loading"><i class="ti ti-check me-1"></i>Simpan Perubahan</span>
                        <span x-show="loading" x-cloak>
                            <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
                        </span>
                    </button>
                    <a href="{{ route('purchasing.orders.show', $order) }}" class="btn w-100 mt-2">Batal</a>
                </div>
            </div>
        </div>
    </div>

    <div class="card anim-fadein" style="animation-delay:100ms">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">Item Pembelian</h3>
            <button type="button" class="btn btn-sm btn-outline-primary" @click="addItem">
                <i class="ti ti-plus me-1"></i>Tambah Baris
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table mb-0">
                <thead>
                    <tr>
                        <th style="min-width:200px">Nama Item</th>
                        <th style="min-width:150px">Deskripsi</th>
                        <th style="width:80px">Qty</th>
                        <th style="width:80px">Satuan</th>
                        <th style="width:140px">Harga Satuan</th>
                        <th style="width:90px">Pajak (%)</th>
                        <th style="width:140px" class="text-end">Subtotal</th>
                        <th style="width:40px"></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(item, i) in items" :key="i">
                        <tr>
                            <td>
                                <input type="text" :name="`items[${i}][item_name]`"
                                       x-model="item.item_name"
                                       class="form-control form-control-sm" required>
                            </td>
                            <td>
                                <input type="text" :name="`items[${i}][description]`"
                                       x-model="item.description"
                                       class="form-control form-control-sm">
                            </td>
                            <td>
                                <input type="number" :name="`items[${i}][qty]`"
                                       x-model.number="item.qty"
                                       class="form-control form-control-sm text-end" min="0.01" step="0.01" required>
                            </td>
                            <td>
                                <input type="text" :name="`items[${i}][uom]`"
                                       x-model="item.uom"
                                       class="form-control form-control-sm" required>
                            </td>
                            <td>
                                <input type="number" :name="`items[${i}][unit_price]`"
                                       x-model.number="item.unit_price"
                                       class="form-control form-control-sm text-end" min="0" step="1" required>
                            </td>
                            <td>
                                <input type="number" :name="`items[${i}][tax_rate]`"
                                       x-model.number="item.tax_rate"
                                       class="form-control form-control-sm text-end" min="0" max="100" step="0.01">
                            </td>
                            <td class="text-end fw-medium" x-text="formatRp(lineTotal(item))"></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-ghost-danger"
                                        @click="removeItem(i)" :disabled="items.length <= 1">
                                    <i class="ti ti-trash"></i>
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</form>

@push('scripts')
<script>
function poEditForm(initialItems) {
    return {
        loading: false,
        items: initialItems.length ? initialItems : [{ item_name: '', description: '', qty: 1, uom: 'pcs', unit_price: 0, tax_rate: 11 }],

        addItem() {
            this.items.push({ item_name: '', description: '', qty: 1, uom: 'pcs', unit_price: 0, tax_rate: 11 });
        },
        removeItem(i) {
            if (this.items.length > 1) this.items.splice(i, 1);
        },
        lineSubtotal(item) { return item.qty * item.unit_price; },
        lineTax(item)      { return this.lineSubtotal(item) * item.tax_rate / 100; },
        lineTotal(item)    { return this.lineSubtotal(item) + this.lineTax(item); },
        grandSubtotal()    { return this.items.reduce((s, i) => s + this.lineSubtotal(i), 0); },
        grandTax()         { return this.items.reduce((s, i) => s + this.lineTax(i), 0); },
        grandTotal()       { return this.grandSubtotal() + this.grandTax(); },
        formatRp(n)        { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); },

        submitForm(e) {
            this.loading = true;
            e.target.submit();
        },
    };
}
</script>
@endpush
@endsection
