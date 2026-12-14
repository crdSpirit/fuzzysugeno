<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class StoreProfileController extends Controller
{
    public function edit()
    {
        $store = auth()->user()->store;
        $store->loadMissing('zone');

        return view('store.profile', compact('store'));
    }

    public function update(Request $request)
    {
        $store = auth()->user()->store;

        $request->validate([
            'store_name' => 'required|string|max:100',
            'owner_name' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'address' => 'nullable|string',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $store->update([
            'store_name' => $request->store_name,
            'owner_name' => $request->owner_name,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
        ]);

        $store->refresh()->loadMissing('zone');

        $message = 'Data toko berhasil diperbarui.';

        if ($store->zone) {
            $message .= ' Zona pengiriman: '.$store->zone->code.' '.$store->zone->name.'.';
        }

        return redirect()
            ->route('store.profile.edit')
            ->with('success', $message);
    }
}
