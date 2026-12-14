<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class DatatablesController extends Controller
{
    /**
     * Data order untuk supplier. Hanya order submitted ke atas.
     * Urutan: Mendesak dulu, lalu skor tertinggi, lalu order terlama.
     */
    public function shipments(Request $request)
    {
        $orders = Order::with(['store.zone', 'shipment'])
            ->whereIn('orders.status', ['submitted', 'processed', 'shipped', 'completed'])
            ->orderByRaw("
                CASE
                    WHEN (orders.submitted_at IS NOT NULL
                        AND TIMESTAMPDIFF(HOUR, orders.submitted_at, NOW()) >= 72) THEN 0
                    ELSE 1
                END ASC
            ")
            ->orderByRaw("
                (
                    SELECT fuzzy_score
                    FROM shipments
                    WHERE shipments.order_id = orders.id
                ) DESC
            ")
            ->orderBy('orders.submitted_at', 'ASC')
            ->orderBy('orders.created_at', 'ASC');

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $orders->whereBetween('orders.order_date', [$request->start_date, $request->end_date]);
        } elseif ($request->filled('start_date')) {
            $orders->whereDate('orders.order_date', '>=', $request->start_date);
        } elseif ($request->filled('end_date')) {
            $orders->whereDate('orders.order_date', '<=', $request->end_date);
        }

        if ($request->filled('priority_label')) {
            $label = $request->input('priority_label');
            $orders->whereHas('shipment', fn ($query) => $query->where('priority_label', $label));
        }

        if ($request->filled('status')) {
            $orders->where('orders.status', $request->input('status'));
        }

        if ($request->filled('store_id')) {
            $orders->where('orders.store_id', $request->input('store_id'));
        }

        return DataTables::of($orders)
            ->addIndexColumn()
            ->setRowId('id')
            ->addColumn('store_name', fn (Order $order) => $order->store->store_name ?? '-')
            ->addColumn('city', fn (Order $order) => $order->store->city ?? '-')
            ->addColumn('zone', fn (Order $order) => $order->store->zone->code ?? '-')
            ->addColumn('status_badge', function (Order $order) {
                $color = match ($order->status) {
                    'draft' => 'secondary',
                    'submitted' => 'warning',
                    'processed' => 'info',
                    'shipped' => 'primary',
                    'completed' => 'success',
                    'cancelled' => 'danger',
                    default => 'secondary',
                };

                $text = match ($order->status) {
                    'submitted' => 'Menunggu',
                    'processed' => 'Diproses',
                    'shipped' => 'Dikirim',
                    'completed' => 'Selesai',
                    default => ucfirst($order->status),
                };

                return '<span class="badge bg-'.$color.'">'.$text.'</span>';
            })
            ->addColumn('priority_badge', function (Order $order) {
                $label = $order->shipment->priority_label ?? null;

                if ($label === null) {
                    return '<span class="badge bg-secondary">Belum dihitung</span>';
                }

                $color = match ($label) {
                    'Mendesak' => 'danger',
                    'Tinggi' => 'warning',
                    'Sedang' => 'info',
                    'Rendah' => 'secondary',
                    default => 'secondary',
                };

                return '<span class="badge bg-'.$color.'">'.$label.'</span>';
            })
            ->addColumn('fuzzy_score', fn (Order $order) => $order->shipment->fuzzy_score !== null
                ? number_format((float) $order->shipment->fuzzy_score, 2, ',', '.')
                : '-')
            ->addColumn('waiting', fn (Order $order) => $order->submitted_at !== null
                ? number_format($order->waitingHours(), 1, ',', '.')
                : '-')
            ->addColumn('shipping_cost', fn (Order $order) => $order->shipment && $order->shipment->shipping_cost !== null
                ? 'Rp '.number_format((float) $order->shipment->shipping_cost, 0, ',', '.')
                : '-')
            ->addColumn('action', function (Order $order) {
                $detail = '<a href="'.route('supplier.orders.show', $order->id).'" class="btn btn-sm btn-outline-primary">Detail</a>';

                if ($order->isAwaitingPriority()) {
                    return $detail.' <button class="btn btn-sm btn-primary process-btn" data-id="'.$order->id.'">Hitung Prioritas</button>';
                }

                return $detail;
            })
            ->rawColumns(['status_badge', 'priority_badge', 'action'])
            ->toJson();
    }
}
