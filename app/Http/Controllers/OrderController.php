<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Shipment;
use App\Models\Sparepart;
use App\Models\Store;
use App\Services\GeoService;
use App\Services\ShippingCostService;
use App\Services\ZoneResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(
        private GeoService $geo,
        private ShippingCostService $shipping,
        private ZoneResolver $zones
    ) {
    }

    /**
     * ============================
     * LIST ORDER MILIK TOKO
     * ============================
     */
    public function index()
    {
        $orders = Order::with('shipment', 'store')
            ->where('store_id', auth()->user()->store_id)
            ->latest()
            ->get();

        return view('orders.index', compact('orders'));
    }

    /**
     * ============================
     * BUAT ORDER BARU (DRAFT)
     * ============================
     */
    public function create()
    {
        $spareparts = Sparepart::where('stock', '>', 0)->get();

        return view('orders.create', compact('spareparts'));
    }

    public function store()
    {
        $order = Order::create([
            'order_code' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
            'store_id' => auth()->user()->store_id,
            'order_date' => now()->toDateString(),
            'status' => 'draft',
            'total_weight' => 0,
            'total_volume' => 0,
            'total_load' => 0,
        ]);

        return redirect()->route('orders.edit', $order->id);
    }

    /**
     * ============================
     * EDIT DRAFT ORDER
     * ============================
     */
    public function edit(Order $order)
    {
        if ($redirect = $this->guardOwnedDraft($order, true)) {
            return $redirect;
        }

        $order->load('items.sparepart', 'shipment');
        $spareparts = Sparepart::where('stock', '>', 0)->get();

        return view('orders.edit', compact('order', 'spareparts'));
    }

    /**
     * ============================
     * TAMBAH ITEM
     * ============================
     */
    public function addItem(Request $request, Order $order)
    {
        if ($redirect = $this->guardOwnedDraft($order, true)) {
            return $redirect;
        }

        $request->validate([
            'sparepart_id' => 'required|exists:spareparts,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $sparepart = Sparepart::findOrFail($request->sparepart_id);

        if ($request->quantity > $sparepart->stock) {
            return back()->with('error', 'Stok tidak mencukupi.');
        }

        OrderItem::create([
            'order_id' => $order->id,
            'sparepart_id' => $sparepart->id,
            'quantity' => $request->quantity,
            'unit_weight' => $sparepart->weight,
            'total_weight' => $sparepart->weight * $request->quantity,
            'unit_volume' => $sparepart->volume_m3,
            'total_volume' => (float) $sparepart->volume_m3 * $request->quantity,
        ]);

        $order->recalculateTotals();

        return back()->with('success', 'Item berhasil ditambahkan.');
    }

    /**
     * ============================
     * HAPUS ITEM (HANYA DRAFT MILIK SENDIRI)
     * ============================
     */
    public function removeItem(OrderItem $item)
    {
        $order = $item->order;

        if ($redirect = $this->guardOwnedDraft($order, true)) {
            return $redirect;
        }

        $item->delete();
        $order->recalculateTotals();

        return back()->with('success', 'Item berhasil dihapus.');
    }

    /**
     * ============================
     * HITUNG JARAK & ONGKIR
     * ============================
     */
    public function previewCheckout(Order $order)
    {
        if ($redirect = $this->guardOwnedDraft($order, true)) {
            return $redirect;
        }

        $order->load('items', 'store');

        if ($order->items->isEmpty()) {
            return back()->with('error', 'Order belum memiliki item.');
        }

        $supplier = Store::where('type', 'supplier')->first();

        if (! $supplier || $supplier->latitude === null || $supplier->longitude === null) {
            return back()->with('error', 'Lokasi supplier belum ditentukan.');
        }

        if ($order->store->latitude === null || $order->store->longitude === null) {
            return redirect()->route('store.profile.edit')
                ->with('error', 'Lengkapi lokasi toko (latitude dan longitude) terlebih dahulu.');
        }

        $distanceKm = $this->geo->haversine(
            (float) $supplier->latitude,
            (float) $supplier->longitude,
            (float) $order->store->latitude,
            (float) $order->store->longitude
        );

        if (! $this->shipping->isServiceable($distanceKm)) {
            return back()->with('error', sprintf(
                'Jarak %.2f km melebihi batas layanan %s km. Order tidak dapat dikirim.',
                $distanceKm,
                number_format($this->shipping->limitKm(), 0, ',', '.')
            ));
        }

        $cost = $this->shipping->calculate($distanceKm);

        Shipment::updateOrCreate(
            ['order_id' => $order->id],
            [
                'distance_km' => round($distanceKm, 2),
                'shipping_cost' => $cost,
            ]
        );

        // Pastikan toko punya zona, walaupun koordinatnya sudah lama tersimpan.
        if ($order->store->zone_id === null) {
            $zone = $this->zones->forStore($order->store);
            $order->store->update(['zone_id' => $zone?->id]);
        }

        return redirect()
            ->route('orders.edit', $order->id)
            ->with('success', sprintf(
                'Jarak %.2f km. Ongkir Rp %s = jarak x Rp %s/km (dibulatkan ke atas per Rp %s).',
                $distanceKm,
                number_format($cost, 0, ',', '.'),
                number_format((int) config('shipping.rate_per_km'), 0, ',', '.'),
                number_format((int) config('shipping.round_to'), 0, ',', '.')
            ));
    }

    /**
     * ============================
     * CHECKOUT FINAL
     * ============================
     */
    public function finalCheckout(Order $order)
    {
        if ($redirect = $this->guardOwnedDraft($order, true)) {
            return $redirect;
        }

        try {
            DB::transaction(function () use ($order) {
                $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'draft') {
                    throw new RuntimeException('Order ini sudah di-checkout.');
                }

                if ($locked->shipment === null) {
                    throw new RuntimeException('Hitung ongkir dan jarak terlebih dahulu.');
                }

                $items = $locked->items()->with('sparepart')->get();

                if ($items->isEmpty()) {
                    throw new RuntimeException('Order belum memiliki item.');
                }

                foreach ($items as $item) {
                    $sparepart = Sparepart::whereKey($item->sparepart_id)->lockForUpdate()->first();

                    if ($sparepart === null || $sparepart->stock < $item->quantity) {
                        throw new RuntimeException(
                            'Stok '.($sparepart?->name ?? 'sparepart').' tidak mencukupi.'
                        );
                    }

                    $sparepart->decrement('stock', $item->quantity);
                }

                $locked->update([
                    'status' => 'submitted',
                    'submitted_at' => now(),
                ]);
            });
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('orders.index')
            ->with('success', 'Order berhasil di-checkout dan dikirim ke supplier.');
    }

    /**
     * Cek pemilik order dan status draft. Satu pintu untuk semua aksi customer.
     */
    private function guardOwnedDraft(Order $order, bool $redirectOnStatus = false)
    {
        if ((int) $order->store_id !== (int) auth()->user()->store_id) {
            abort(403, 'Order ini bukan milik toko Anda.');
        }

        if ($order->status !== 'draft') {
            if ($redirectOnStatus) {
                return redirect()->route('orders.index')
                    ->with('error', 'Order yang sudah dikirim tidak dapat diubah.');
            }

            abort(403, 'Order ini sudah tidak berstatus draft.');
        }

        return null;
    }
}
