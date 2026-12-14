<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Lembar Kurir - {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</title>
    <style>
        * { box-sizing: border-box; }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #111;
            margin: 18px;
        }

        h1 { font-size: 15px; margin: 0 0 2px; }
        h2 { font-size: 13px; margin: 16px 0 6px; }
        .muted { color: #555; }

        .header {
            border-bottom: 2px solid #111;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #888; padding: 4px 5px; vertical-align: top; text-align: left; }
        th { background: #eee; font-size: 10px; }
        .center { text-align: center; }
        .right { text-align: right; }

        .trip-head {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            border-bottom: 1px solid #111;
            margin-top: 14px;
            padding-bottom: 3px;
        }

        .signature { margin-top: 24px; display: flex; justify-content: space-between; }
        .signature div { width: 45%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }

        @page { size: A4 landscape; margin: 10mm; }

        @media print {
            body { margin: 0; }
            .no-print { display: none; }
        }
    </style>
</head>

<body>

    <div class="header">
        <h1>LEMBAR KERJA KURIR - PRIORITAS PENGIRIMAN</h1>
        <div class="muted">
            PT Jateng Top - Jl. Industri Raya No. 1, Semarang
        </div>
        <div class="muted">
            Tanggal: {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }} ·
            Dicetak: {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>

    <div class="no-print mb-2">
        <button onclick="window.print()">Cetak</button>
    </div>

    @forelse ($trips as $trip)
        @php
            $stops = $trip->shipments->sortBy('stop_sequence');
        @endphp

        <div class="trip-head">
            <div>
                <strong>Trip {{ $trip->vehicle_no }}</strong> -
                Zona {{ $trip->zone->code ?? '-' }} {{ $trip->zone->name ?? '' }}
            </div>
            <div>
                Muatan: {{ number_format((float) $trip->total_load, 2, ',', '.') }} kg-ekuivalen ·
                {{ $stops->count() }} titik
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th class="center" style="width:4%">No</th>
                    <th style="width:11%">Kode Order</th>
                    <th style="width:15%">Toko</th>
                    <th style="width:25%">Alamat</th>
                    <th style="width:11%">Telepon</th>
                    <th style="width:18%">Item</th>
                    <th class="center" style="width:6%">Jarak</th>
                    <th class="center" style="width:9%">Prioritas</th>
                    <th class="right" style="width:8%">Beban</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($stops as $shipment)
                    @php
                        $order = $shipment->order;
                        $items = $order?->items->map(
                            fn ($item) => $item->quantity . 'x ' . $item->sparepart->name
                        )->implode(', ');
                    @endphp
                    <tr>
                        <td class="center">{{ $shipment->stop_sequence }}</td>
                        <td>{{ $order->order_code }}</td>
                        <td>{{ $order->store->store_name }}</td>
                        <td>{{ $order->store->address }}</td>
                        <td>{{ $order->store->phone }}</td>
                        <td>{{ $items }}</td>
                        <td class="center">{{ number_format((float) $shipment->distance_km, 2, ',', '.') }} km</td>
                        <td class="center">
                            {{ $order->priorityLabel() ?? '-' }}
                            ({{ $order->priorityScore() !== null ? number_format($order->priorityScore(), 2, ',', '.') : '-' }})
                        </td>
                        <td class="right">{{ number_format((float) $order->total_load, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p>Tidak ada rencana pengiriman pada tanggal ini.</p>
    @endforelse

    @if ($trips->isNotEmpty())
        <div class="signature">
            <div>Disiapkan oleh (Admin Supplier)</div>
            <div>Diterima oleh (Kurir)</div>
        </div>
    @endif

</body>

</html>
