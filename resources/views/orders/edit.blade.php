@extends('layouts.app')

@section('content')
    <div class="container py-4">

        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0">
                Order <span class="text-primary">{{ $order->order_code }}</span>
            </h4>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- CARD TAMBAH ITEM --}}
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light fw-semibold">
                Tambah Item Ban
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('orders.items.add', $order->id) }}" class="row g-3">
                    @csrf

                    <div class="col-md-6">
                        <label class="form-label">Pilih Ban</label>
                        <select name="sparepart_id" class="form-select" required>
                            <option value="">-- Pilih Ban --</option>
                            @foreach ($spareparts as $sp)
                                <option value="{{ $sp->id }}">
                                    {{ $sp->name }} (stok: {{ $sp->stock }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Qty</label>
                        <input type="number" name="quantity" class="form-control" min="1" required>
                    </div>

                    <div class="col-md-3 d-flex align-items-end">
                        <button class="btn btn-success w-100">
                            <i class="bi bi-plus-circle me-1"></i> Tambah
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- CARD LIST ITEM --}}
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light fw-semibold">
                Daftar Item Order
            </div>
            <div class="card-body p-0">
                <table class="table table-hover table-bordered mb-0">
                    <thead class="table-secondary text-center align-middle">
                        <tr>
                            <th>Ban</th>
                            <th width="100">Qty</th>
                            <th width="150">Berat (kg)</th>
                            <th width="120">Volume (m3)</th>
                            <th width="100">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($order->items as $item)
                            <tr class="align-middle">
                                <td>{{ $item->sparepart->name }}</td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-center">{{ number_format((float) $item->total_weight, 2, ',', '.') }}</td>
                                <td class="text-center">{{ number_format((float) $item->total_volume, 4, ',', '.') }}</td>
                                <td class="text-center">
                                    <form method="POST" action="{{ route('orders.items.remove', $item->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Belum ada item ditambahkan
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TOTAL & CHECKOUT --}}
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="row align-items-center">

                    <div class="col-md-7 mb-3 mb-md-0">
                        <h5 class="mb-1">
                            Total Berat :
                            <span class="text-primary fw-bold">
                                {{ number_format((float) $order->total_weight, 2, ',', '.') }} kg
                            </span>
                        </h5>

                        <div class="text-muted small">
                            Volume : {{ number_format((float) $order->total_volume, 4, ',', '.') }} m3
                            ({{ number_format((float) config('fuzzy.density_kg_per_m3'), 0, ',', '.') }} kg/m3)<br>
                            Beban untuk fuzzy : <strong>{{ number_format((float) $order->total_load, 2, ',', '.') }} kg-ekuivalen</strong>
                        </div>

                        @if ($order->shipment)
                            <hr>
                            <div class="text-muted small">
                                Jarak : {{ number_format((float) $order->shipment->distance_km, 2, ',', '.') }} km
                                (batas layanan {{ number_format((float) config('shipping.max_distance_km'), 0, ',', '.') }} km)<br>
                                Ongkir :
                                <strong>Rp {{ number_format((float) $order->shipment->shipping_cost, 0, ',', '.') }}</strong>
                            </div>
                            <div class="alert alert-info mt-3 mb-0 small">
                                <strong>Rumus ongkir:</strong>
                                jarak (km) x Rp {{ number_format((int) config('shipping.rate_per_km'), 0, ',', '.') }}/km,
                                dibulatkan ke atas per Rp {{ number_format((int) config('shipping.round_to'), 0, ',', '.') }}.
                                Ongkir tidak memakai perhitungan fuzzy.
                            </div>
                        @endif
                    </div>

                    <div class="col-md-5 text-end">
                        <form method="POST" action="{{ route('orders.previewCheckout', $order->id) }}">
                            @csrf
                            <button class="btn btn-outline-primary">
                                <i class="bi bi-geo-alt me-1"></i> Hitung Ongkir & Jarak
                            </button>
                        </form>

                        @if ($order->shipment)
                            <form method="POST" action="{{ route('orders.finalCheckout', $order->id) }}" class="mt-2">
                                @csrf
                                <button class="btn btn-success">
                                    <i class="bi bi-check2-circle me-1"></i> Checkout & Kirim ke Supplier
                                </button>
                            </form>
                        @endif
                    </div>

                </div>
            </div>
        </div>

    </div>
@endsection
