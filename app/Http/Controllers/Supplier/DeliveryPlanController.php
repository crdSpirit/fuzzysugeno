<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Models\DeliveryTrip;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\Zone;
use App\Services\DeliveryPlanningService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliveryPlanController extends Controller
{
    public function __construct(private DeliveryPlanningService $planner)
    {
    }

    /**
     * Halaman rencana pengiriman.
     */
    public function index(Request $request)
    {
        $date = $this->validDate($request->input('date'));
        $capacity = (float) $request->input('capacity', 1500);
        $vehicles = (int) $request->input('vehicles', 1);

        $trips = DeliveryTrip::with([
            'zone',
            'shipments.order.store',
            'shipments.order.items.sparepart',
        ])
            ->whereDate('trip_date', $date)
            ->orderBy('vehicle_no')
            ->get();

        $candidates = $this->candidates();

        return view('supplier.delivery_plan', [
            'date' => $date,
            'capacity' => $capacity,
            'vehicles' => $vehicles,
            'trips' => $trips,
            'candidateCount' => $candidates->count(),
        ]);
    }

    /**
     * Bentuk trip untuk satu tanggal.
     */
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'capacity' => 'required|numeric|min:1',
            'vehicles' => 'required|integer|min:1|max:20',
        ]);

        $date = Carbon::parse($validated['date'])->toDateString();

        $candidates = $this->candidates();

        if ($candidates->isEmpty()) {
            return back()->with('error', 'Belum ada order yang siap dijadwalkan. Hitung prioritas dulu.');
        }

        $rows = $candidates->map(function (Order $order) {
            return [
                'id' => $order->id,
                'zone_id' => (int) ($order->store->zone_id ?? 0),
                'zone_code' => $order->store->zone->code ?? 'Z1',
                'score' => (float) ($order->shipment->fuzzy_score ?? 0),
                'label' => (string) ($order->shipment->priority_label ?? 'Rendah'),
                'load' => (float) ($order->total_load ?? 0),
                'distance_km' => (float) ($order->shipment->distance_km ?? 0),
                'submitted_at' => optional($order->submitted_at)->toDateTimeString() ?? now()->toDateTimeString(),
            ];
        })->all();

        $plan = $this->planner->plan(
            $rows,
            (float) $validated['capacity'],
            (int) $validated['vehicles']
        );

        DB::transaction(function () use ($plan, $date) {
            $oldTrips = DeliveryTrip::whereDate('trip_date', $date)->pluck('id');

            if ($oldTrips->isNotEmpty()) {
                Shipment::whereIn('delivery_trip_id', $oldTrips)->update([
                    'delivery_trip_id' => null,
                    'stop_sequence' => null,
                ]);

                DeliveryTrip::whereIn('id', $oldTrips)->delete();
            }

            foreach ($plan['trips'] as $trip) {
                $zone = Zone::where('code', $trip['zone_code'])->first();

                if ($zone === null) {
                    // Zona belum ada di database: pakai zona default.
                    $zone = Zone::where('code', 'Z1')->first();
                }

                if ($zone === null) {
                    continue;
                }

                $tripModel = DeliveryTrip::create([
                    'trip_date' => $date,
                    'zone_id' => $zone->id,
                    'vehicle_no' => $trip['vehicle_no'],
                    'total_load' => round($trip['total_load'], 2),
                    'status' => 'planned',
                ]);

                foreach ($trip['orders'] as $row) {
                    Shipment::where('order_id', $row['id'])->update([
                        'delivery_trip_id' => $tripModel->id,
                        'stop_sequence' => $row['stop_sequence'],
                    ]);
                }
            }
        });

        $deferred = count($plan['unassigned']);

        return redirect()
            ->route('supplier.delivery-plan.index', ['date' => $date])
            ->with('success', sprintf(
                '%d trip dibuat untuk %s. %d order ditunda ke hari berikutnya.',
                count($plan['trips']),
                Carbon::parse($date)->format('d/m/Y'),
                $deferred
            ));
    }

    /**
     * Lembar untuk kurir (siap cetak).
     */
    public function print(Request $request)
    {
        $date = $this->validDate($request->input('date'));

        $trips = DeliveryTrip::with([
            'zone',
            'shipments.order.store',
            'shipments.order.items.sparepart',
        ])
            ->whereDate('trip_date', $date)
            ->orderBy('vehicle_no')
            ->get();

        return view('supplier.delivery_plan_print', compact('trips', 'date'));
    }

    /**
     * Order yang siap dijadwalkan: submitted/processed, sudah dihitung, belum dikirim.
     */
    private function candidates()
    {
        return Order::with(['store.zone', 'shipment'])
            ->whereIn('status', ['submitted', 'processed'])
            ->whereHas('shipment', fn ($query) => $query->whereNotNull('calculated_at'))
            ->orderByDesc('id')
            ->get();
    }

    private function validDate(?string $value): string
    {
        try {
            return Carbon::parse($value ?? 'today')->toDateString();
        } catch (\Throwable $exception) {
            return Carbon::today()->toDateString();
        }
    }
}
