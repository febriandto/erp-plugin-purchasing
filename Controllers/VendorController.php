<?php

namespace Plugins\purchasing\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Plugins\purchasing\Models\Vendor;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $vendors = Vendor::query()
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%$s%")
                ->orWhere('code', 'like', "%$s%"))
            ->when($request->status !== null && $request->status !== '', fn($q) =>
                $q->where('is_active', $request->status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('purchasing::vendors.index', compact('vendors'));
    }

    public function create()
    {
        $code = Vendor::generateCode();
        return view('purchasing::vendors.create', compact('code'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code'           => 'required|string|max:30|unique:vendors,code',
            'name'           => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email'          => 'nullable|email|max:255',
            'phone'          => 'nullable|string|max:30',
            'address'        => 'nullable|string',
            'npwp'           => 'nullable|string|max:30',
        ]);
        $data['is_active'] = $request->boolean('is_active');

        Vendor::create($data);

        return redirect()->route('purchasing.vendors.index')
            ->with('success', "Vendor \"{$data['name']}\" berhasil ditambahkan.");
    }

    public function edit(Vendor $vendor)
    {
        return view('purchasing::vendors.edit', compact('vendor'));
    }

    public function update(Request $request, Vendor $vendor)
    {
        $data = $request->validate([
            'code'           => "required|string|max:30|unique:vendors,code,{$vendor->id}",
            'name'           => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email'          => 'nullable|email|max:255',
            'phone'          => 'nullable|string|max:30',
            'address'        => 'nullable|string',
            'npwp'           => 'nullable|string|max:30',
        ]);
        $data['is_active'] = $request->boolean('is_active');

        $vendor->update($data);

        return redirect()->route('purchasing.vendors.index')
            ->with('success', "Vendor \"{$vendor->name}\" berhasil diupdate.");
    }

    public function destroy(Vendor $vendor)
    {
        if ($vendor->purchaseOrders()->exists()) {
            return back()->with('error', 'Vendor tidak bisa dihapus karena masih memiliki Purchase Order.');
        }

        $vendor->delete();
        return redirect()->route('purchasing.vendors.index')
            ->with('success', 'Vendor berhasil dihapus.');
    }
}
