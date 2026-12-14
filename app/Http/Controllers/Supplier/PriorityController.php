<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderPriorityService;
use Illuminate\Support\Facades\DB;
use Throwable;

class PriorityController extends Controller
{
    public function __construct(private OrderPriorityService $priorities)
    {
    }

    /**
     * Hitung prioritas satu order (hanya submitted/processed).
     */
    public function process(Order $order)
    {
        if (! $order->isAwaitingPriority()) {
            return back()->with('error', 'Hanya order berstatus submitted atau processed yang dapat dihitung.');
        }

        if ($order->shipment === null) {
            return back()->with('error', 'Hitung ongkir dan jarak terlebih dahulu.');
        }

        $result = $this->priorities->calculate($order);

        return redirect()
            ->route('supplier.orders.show', $order->id)
            ->with('success', sprintf(
                'Prioritas dihitung: skor %.2f (%s).',
                $result['score'],
                $result['label']
            ));
    }

    /**
     * Hitung ulang semua order submitted/processed yang belum dikirim.
     */
    public function processAll()
    {
        $orders = Order::query()
            ->whereIn('status', ['submitted', 'processed'])
            ->whereHas('shipment')
            ->with('shipment')
            ->get();

        $processed = 0;
        $failed = [];

        DB::transaction(function () use ($orders, &$processed, &$failed) {
            foreach ($orders as $order) {
                try {
                    $this->priorities->calculate($order);
                    $processed++;
                } catch (Throwable $exception) {
                    $failed[] = $order->order_code.': '.$exception->getMessage();
                }
            }
        });

        $urgent = Order::query()
            ->whereIn('status', ['submitted', 'processed'])
            ->whereHas('shipment', fn ($query) => $query->where('priority_label', 'Mendesak'))
            ->count();

        return response()->json([
            'success' => true,
            'processed' => $processed,
            'failed' => $failed,
            'urgent' => $urgent,
            'message' => sprintf(
                '%d order dihitung ulang. %d order mendesak.',
                $processed,
                $urgent
            ),
        ]);
    }
}
