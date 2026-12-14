<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Store;

class SupplierDashboardController extends Controller
{
    /**
     * Dashboard untuk customer dan supplier.
     */
    public function dashboard()
    {
        $totalOrder = Order::count();
        $pendingOrder = Order::where('status', 'submitted')->count();
        $processedOrder = Order::where('status', 'processed')->count();
        $shippedOrder = Order::where('status', 'shipped')->count();
        $completedOrder = Order::where('status', 'completed')->count();
        $urgentOrder = Order::whereIn('status', ['submitted', 'processed'])
            ->whereHas('shipment', fn ($query) => $query->where('priority_label', 'Mendesak'))
            ->count();

        return view('supplier.dashboard', compact(
            'totalOrder',
            'pendingOrder',
            'processedOrder',
            'shippedOrder',
            'completedOrder',
            'urgentOrder'
        ));
    }

    /**
     * Daftar order masuk (DataTables).
     */
    public function orders()
    {
        $stores = Store::where('type', 'customer')->orderBy('store_name')->get();

        return view('supplier.orders_datatable', compact('stores'));
    }

    /**
     * Detail order + perhitungan fuzzy.
     */
    public function show(Order $order)
    {
        $order->load(['store.zone', 'items.sparepart', 'shipment.trip.zone']);

        return view('supplier.order_detail', compact('order'));
    }
}
