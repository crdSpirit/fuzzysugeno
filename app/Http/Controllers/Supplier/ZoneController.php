<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\Zone;
use Illuminate\Http\Request;

class ZoneController extends Controller
{
    /**
     * Daftar toko customer dan zonanya. Supplier boleh mengubah zona.
     */
    public function index()
    {
        $stores = Store::with('zone')
            ->where('type', 'customer')
            ->orderBy('store_code')
            ->get();

        $zones = Zone::orderBy('code')->get();

        return view('supplier.zones', compact('stores', 'zones'));
    }

    public function update(Request $request, Store $store)
    {
        if ($store->type !== 'customer') {
            return back()->with('error', 'Zona hanya dapat diatur untuk toko customer.');
        }

        $validated = $request->validate([
            'zone_id' => 'required|exists:zones,id',
        ]);

        $store->update(['zone_id' => $validated['zone_id']]);

        return back()->with('success', 'Zona toko '.$store->store_name.' berhasil disimpan.');
    }
}
