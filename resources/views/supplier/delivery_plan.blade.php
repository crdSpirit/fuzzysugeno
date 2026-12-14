@extends('layouts.app')

@section('content')
    <div class="container py-4">

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1"><i class="bi bi-truck me-1"></i> Rencana Pengiriman</h4>
                <small class="text-muted">
                    Satu trip mengelompokkan order searah. Order yang tidak muat ditunda ke hari berikutnya.
                </small>
            </div>
            <a href="{{ route('supplier.delivery-plan.print', ['date' => $date]) }}"
                target="_blank" class="btn btn-outline-dark">
                <i class="bi bi-printer me-1"></i> Cetak Lembar Kurir
            </a>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form method="POST" action="{{ route('supplier.delivery-plan.generate') }}" class="row g-3">
                    @csrf

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Tanggal Rencana</label>
                        <input type="date" name="date" class="form-control" value="{{ $date }}" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Kapasitas Kendaraan (kg-ekuivalen)</label>
                        <input type="number" step="1" min="1" name="capacity" class="form-control"
                            value="{{ (int) $capacity }}" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Jumlah Kendaraan per Hari</label>
                        <input type="number" step="1" min="1" max="20" name="vehicles" class="form-control"
                            value="{{ $vehicles }}" required>
                    </div>

                    <div class="col-md-3 d-flex align-items-end">
                        <button class="btn btn-primary w-100">
                            <i class="bi bi-magic me-1"></i> Bentuk Rencana
                        </button>
                    </div>
                </form>

                <div class="text-muted small mt-3">
                    {{ $candidateCount }} order siap dijadwalkan (sudah dihitung prioritas, belum dikirim).
                </div>
            </div>
        </div>

        @forelse ($trips as $trip)
            @php
                $stops = $trip->shipments->sortBy('stop_sequence');
                $hasUrgent = $stops->contains(fn ($s) => $s->order?->priorityLabel() === 'Mendesak');
            @endphp
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <span class="badge bg-primary">Trip {{ $trip->vehicle_no }}</span>
                        <span class="fw-semibold ms-2">
                            {{ $trip->zone->code ?? '-' }} {{ $trip->zone->name ?? '' }}
                        </span>
                        @if ($hasUrgent)
                            <span class="badge bg-danger ms-2">Ada order mendesak</span>
                        @endif
                    </div>
                    <div class="text-muted small">
                        {{ $trip->trip_date->format('d/m/Y') }} ·
                        Muatan {{ number_format((float) $trip->total_load, 2, ',', '.') }} kg-ekuivalen
                    </div>
                </div>

                <div class="card-body p-0">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th width="60" class="text-center">Stop</th>
                                <th>Kode Order</th>
                                <th>Toko</th>
                                <th>Alamat</th>
                                <th>Telepon</th>
                                <th class="text-center">Jarak</th>
                                <th class="text-center">Prioritas</th>
                                <th class="text-end">Beban</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($stops as $shipment)
                                @php
                                    $order = $shipment->order;
                                    $label = $order?->priorityLabel();
                                    $color = match ($label) {
                                        'Mendesak' => 'danger',
                                        'Tinggi' => 'warning',
                                        'Sedang' => 'info',
                                        'Rendah' => 'secondary',
                                        default => 'secondary',
                                    };
                                @endphp
                                <tr>
                                    <td class="text-center fw-bold">{{ $shipment->stop_sequence }}</td>
                                    <td class="text-primary fw-semibold">
                                        <a href="{{ route('supplier.orders.show', $order->id) }}">{{ $order->order_code }}</a>
                                    </td>
                                    <td>{{ $order->store->store_name }}</td>
                                    <td class="small">{{ $order->store->address }}</td>
                                    <td>{{ $order->store->phone }}</td>
                                    <td class="text-center">{{ number_format((float) $shipment->distance_km, 2, ',', '.') }} km</td>
                                    <td class="text-center">
                                        <span class="badge bg-{{ $color }}">{{ $label ?? '-' }}</span>
                                        <div class="small text-muted">
                                            {{ $order->priorityScore() !== null ? number_format($order->priorityScore(), 2, ',', '.') : '-' }}
                                        </div>
                                    </td>
                                    <td class="text-end">{{ number_format((float) $order->total_load, 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="alert alert-secondary">
                Belum ada rencana pengiriman untuk tanggal ini. Pilih tanggal lalu tekan "Bentuk Rencana".
            </div>
        @endforelse

    </div>
@endsection
