@extends('layouts.app')

@section('content')
    @php
        $shipment = $order->shipment;
        $detail = $shipment?->fuzzy_detail;
        $label = $shipment?->priority_label;
        $labelColor = match ($label) {
            'Mendesak' => 'danger',
            'Tinggi' => 'warning',
            'Sedang' => 'info',
            'Rendah' => 'secondary',
            default => 'secondary',
        };
    @endphp

    <div class="container py-4">

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">
                    Detail Order <span class="text-primary">{{ $order->order_code }}</span>
                </h4>
                <small class="text-muted">Informasi pesanan, prioritas, dan pengiriman</small>
            </div>
            <a href="{{ route('supplier.orders') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        {{-- INFO TOKO --}}
        <div class="row mb-4">
            <div class="col-md-4 mb-3 mb-md-0">
                <div class="card shadow-sm h-100 border-0">
                    <div class="card-body d-flex align-items-center">
                        <div class="me-3 fs-3 text-primary"><i class="bi bi-shop"></i></div>
                        <div>
                            <small class="text-muted">Toko</small>
                            <h5 class="fw-semibold mb-0">{{ $order->store->store_name }}</h5>
                            <small class="text-muted">{{ $order->store->phone ?? '-' }}</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4 mb-3 mb-md-0">
                <div class="card shadow-sm h-100 border-0">
                    <div class="card-body d-flex align-items-center">
                        <div class="me-3 fs-3 text-success"><i class="bi bi-geo-alt"></i></div>
                        <div>
                            <small class="text-muted">Alamat</small>
                            <div class="fw-semibold small">{{ $order->store->address ?? '-' }}</div>
                            <small class="text-muted">{{ $order->store->city ?? '-' }}</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow-sm h-100 border-0">
                    <div class="card-body d-flex align-items-center">
                        <div class="me-3 fs-3 text-warning"><i class="bi bi-signpost-split"></i></div>
                        <div>
                            <small class="text-muted">Zona</small>
                            <h5 class="fw-semibold mb-0">
                                {{ $order->store->zone->code ?? '-' }}
                                <span class="fs-6 text-muted">{{ $order->store->zone->name ?? '' }}</span>
                            </h5>
                            @if ($shipment?->trip)
                                <small class="text-muted">
                                    Trip {{ $shipment->trip->vehicle_no }} / stop {{ $shipment->stop_sequence }}
                                </small>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- LIST ITEM --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-list-check me-1"></i> Daftar Item Ban
            </div>
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-center">
                        <tr>
                            <th>Ban</th>
                            <th>Ukuran</th>
                            <th width="90">Qty</th>
                            <th width="120">Berat (kg)</th>
                            <th width="120">Volume (m3)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="fw-medium">{{ $item->sparepart->name }}</td>
                                <td class="text-center">{{ $item->sparepart->size }}</td>
                                <td class="text-center"><span class="badge bg-dark-lt">{{ $item->quantity }}</span></td>
                                <td class="text-center">{{ number_format((float) $item->total_weight, 2, ',', '.') }}</td>
                                <td class="text-center">{{ number_format((float) $item->total_volume, 4, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- SUMMARY --}}
        <div class="row mb-4">
            <div class="col-md-3 mb-3 mb-md-0">
                <div class="card shadow-sm border-0 h-100 text-center">
                    <div class="card-body">
                        <i class="bi bi-box-seam fs-3 text-primary mb-1"></i>
                        <small class="text-muted d-block">Berat / Volume</small>
                        <h5 class="fw-bold mb-0">
                            {{ number_format((float) $order->total_weight, 2, ',', '.') }} kg
                        </h5>
                        <small class="text-muted">{{ number_format((float) $order->total_volume, 4, ',', '.') }} m3</small>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-3 mb-md-0">
                <div class="card shadow-sm border-0 h-100 text-center">
                    <div class="card-body">
                        <i class="bi bi-speedometer2 fs-3 text-info mb-1"></i>
                        <small class="text-muted d-block">Beban Fuzzy</small>
                        <h5 class="fw-bold mb-0">
                            {{ number_format((float) $order->total_load, 2, ',', '.') }}
                        </h5>
                        <small class="text-muted">kg-ekuivalen</small>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-3 mb-md-0">
                <div class="card shadow-sm border-0 h-100 text-center">
                    <div class="card-body">
                        <i class="bi bi-signpost-2 fs-3 text-success mb-1"></i>
                        <small class="text-muted d-block">Jarak</small>
                        <h5 class="fw-bold mb-0">
                            {{ $shipment ? number_format((float) $shipment->distance_km, 2, ',', '.') . ' km' : '-' }}
                        </h5>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card shadow-sm border-0 h-100 text-center">
                    <div class="card-body">
                        <i class="bi bi-cash-coin fs-3 text-warning mb-1"></i>
                        <small class="text-muted d-block">Ongkir</small>
                        <h5 class="fw-bold mb-0">
                            {{ $shipment && $shipment->shipping_cost !== null ? 'Rp ' . number_format((float) $shipment->shipping_cost, 0, ',', '.') : '-' }}
                        </h5>
                    </div>
                </div>
            </div>
        </div>

        {{-- PRIORITAS & AKSI --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                @if (! $shipment)
                    <div class="alert alert-warning mb-0">
                        Ongkir dan jarak belum dihitung oleh customer.
                    </div>
                @elseif (! $shipment->calculated_at)
                    <div class="alert alert-warning">
                        Prioritas belum dihitung. Tunggu waktu menunjukkan
                        {{ number_format($order->waitingHours(), 1, ',', '.') }} jam sejak order disubmit.
                    </div>

                    <form action="{{ route('supplier.shipments.process', $order->id) }}" method="POST">
                        @csrf
                        <button class="btn btn-success btn-lg px-4">
                            <i class="bi bi-cpu me-1"></i> Hitung Prioritas (Fuzzy Sugeno)
                        </button>
                    </form>
                @else
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div>
                            <div class="text-muted small">Prioritas</div>
                            <span class="badge bg-{{ $labelColor }} fs-5">{{ $label }}</span>
                            <div class="mt-2 text-muted small">
                                Skor {{ number_format((float) $shipment->fuzzy_score, 2, ',', '.') }} ·
                                Waktu tunggu {{ number_format($order->waitingHours(), 1, ',', '.') }} jam ·
                                Dihitung {{ $shipment->calculated_at->format('d/m/Y H:i') }}
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            @if ($order->isAwaitingPriority())
                                <form action="{{ route('supplier.shipments.process', $order->id) }}" method="POST">
                                    @csrf
                                    <button class="btn btn-outline-success">
                                        <i class="bi bi-arrow-repeat me-1"></i> Hitung Ulang
                                    </button>
                                </form>
                            @endif

                            @if ($order->status === 'processed')
                                <form action="{{ route('supplier.shipments.ship', $order->id) }}" method="POST">
                                    @csrf
                                    <button class="btn btn-primary">
                                        <i class="bi bi-truck me-1"></i> Kirim Barang
                                    </button>
                                </form>
                            @endif

                            @if ($order->status === 'shipped')
                                <form action="{{ route('supplier.shipments.deliver', $order->id) }}" method="POST">
                                    @csrf
                                    <button class="btn btn-success">
                                        <i class="bi bi-check2-circle me-1"></i> Tandai Diterima
                                    </button>
                                </form>
                            @endif

                            @if ($order->status === 'completed')
                                <span class="badge bg-success-lt fs-6 align-self-center">
                                    Order selesai {{ $shipment->delivered_at?->format('d/m/Y H:i') }}
                                </span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- PANEL PERHITUNGAN --}}
        @if ($detail)
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-calculator me-1"></i> Lihat Perhitungan</span>
                    <button class="btn btn-sm btn-outline-primary" type="button"
                        data-bs-toggle="collapse" data-bs-target="#calcPanel">
                        Tampilkan / Sembunyikan
                    </button>
                </div>

                <div class="collapse" id="calcPanel">
                    <div class="card-body">

                        <h6 class="fw-bold">1. Input</h6>
                        <table class="table table-sm table-bordered w-auto">
                            <tr><th>Jarak (Haversine)</th><td>{{ number_format((float) ($detail['distance_km'] ?? 0), 2, ',', '.') }} km</td></tr>
                            <tr><th>Berat aktual</th><td>{{ number_format((float) ($detail['total_weight'] ?? 0), 2, ',', '.') }} kg</td></tr>
                            <tr><th>Volume</th><td>{{ number_format((float) ($detail['total_volume'] ?? 0), 4, ',', '.') }} m3</td></tr>
                            <tr><th>Berat volumetrik</th><td>{{ number_format((float) ($detail['volumetric_weight'] ?? 0), 2, ',', '.') }} kg (densitas {{ number_format((float) ($detail['density_kg_per_m3'] ?? 0), 0, ',', '.') }} kg/m3)</td></tr>
                            <tr><th>Beban dipakai</th><td><strong>{{ number_format((float) ($detail['load_kg'] ?? 0), 2, ',', '.') }} kg-ekuivalen</strong></td></tr>
                            <tr><th>Waktu tunggu</th><td>{{ number_format((float) ($detail['waiting_hours'] ?? 0), 2, ',', '.') }} jam</td></tr>
                        </table>

                        <h6 class="fw-bold mt-4">2. Derajat Keanggotaan</h6>
                        <div class="row">
                            <div class="col-md-4">
                                <table class="table table-sm table-bordered">
                                    <thead><tr><th>Jarak</th><th>Nilai</th></tr></thead>
                                    <tbody>
                                    @foreach (($detail['memberships']['distance'] ?? []) as $set => $value)
                                        <tr><td>{{ $set }}</td><td>{{ number_format((float) $value, 4, ',', '.') }}</td></tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="col-md-4">
                                <table class="table table-sm table-bordered">
                                    <thead><tr><th>Beban</th><th>Nilai</th></tr></thead>
                                    <tbody>
                                    @foreach (($detail['memberships']['load'] ?? []) as $set => $value)
                                        <tr><td>{{ $set }}</td><td>{{ number_format((float) $value, 4, ',', '.') }}</td></tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="col-md-4">
                                <table class="table table-sm table-bordered">
                                    <thead><tr><th>Waktu Tunggu</th><th>Nilai</th></tr></thead>
                                    <tbody>
                                    @foreach (($detail['memberships']['waiting'] ?? []) as $set => $value)
                                        <tr><td>{{ $set }}</td><td>{{ number_format((float) $value, 4, ',', '.') }}</td></tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <h6 class="fw-bold mt-4">3. Rule yang Aktif</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead class="bg-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Waktu</th>
                                        <th>Jarak</th>
                                        <th>Beban</th>
                                        <th>Alpha (min)</th>
                                        <th>z</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @foreach (($detail['fired_rules'] ?? []) as $rule)
                                    <tr>
                                        <td>{{ $rule['no'] }}</td>
                                        <td>{{ $rule['waiting'] }}</td>
                                        <td>{{ $rule['distance'] }}</td>
                                        <td>{{ $rule['load'] }}</td>
                                        <td>{{ number_format((float) $rule['alpha'], 4, ',', '.') }}</td>
                                        <td>{{ number_format((float) $rule['z'], 2, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>

                        <h6 class="fw-bold mt-4">4. Defuzzifikasi</h6>
                        <p class="mb-1">
                            z = 100 x (0,60 x W + 0,25 x J + 0,15 x B)
                        </p>
                        <p class="mb-1">
                            Total alpha = {{ number_format((float) ($detail['alpha_total'] ?? 0), 4, ',', '.') }}
                        </p>
                        <p class="mb-0">
                            Skor = sum(alpha x z) / sum(alpha) =
                            <strong>{{ number_format((float) ($detail['score'] ?? 0), 2, ',', '.') }}</strong>
                            → label <strong>{{ $detail['label'] ?? '-' }}</strong>
                        </p>
                    </div>
                </div>
            </div>
        @endif

    </div>
@endsection
