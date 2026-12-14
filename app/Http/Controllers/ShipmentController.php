<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

class ShipmentController extends Controller
{
    /**
     * =====================================
     * KIRIM BARANG (supplier)
     * =====================================
     */
    public function ship(Order $order)
    {
        if ($order->status !== 'processed') {
            return back()->with('error', 'Order belum siap dikirim. Hitung prioritas terlebih dahulu.');
        }

        if ($order->shipment === null || $order->shipment->calculated_at === null) {
            return back()->with('error', 'Prioritas order belum dihitung.');
        }

        DB::transaction(function () use ($order) {
            $order->update(['status' => 'shipped']);

            $order->shipment->update(['shipped_at' => now()]);
        });

        return redirect()
            ->route('supplier.orders.show', $order->id)
            ->with('success', 'Barang berhasil dikirim.');
    }

    /**
     * =====================================
     * TANDAI DITERIMA (supplier)
     * =====================================
     */
    public function deliver(Order $order)
    {
        if ($order->status !== 'shipped') {
            return back()->with('error', 'Hanya order yang sedang dikirim yang dapat diselesaikan.');
        }

        DB::transaction(function () use ($order) {
            $order->update(['status' => 'completed']);

            $order->shipment?->update(['delivered_at' => now()]);
        });

        return redirect()
            ->route('supplier.orders.show', $order->id)
            ->with('success', 'Order ditandai selesai.');
    }
}
