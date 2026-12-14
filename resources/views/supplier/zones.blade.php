@extends('layouts.app')

@section('content')
    <div class="container py-4">

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="mb-4">
            <h4 class="fw-bold mb-1"><i class="bi bi-signpost-split me-1"></i> Zona Toko</h4>
            <small class="text-muted">
                Zona dihitung otomatis dari jarak dan arah. Supplier boleh mengubahnya secara manual.
            </small>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Kode</th>
                            <th>Nama Toko</th>
                            <th>Kota</th>
                            <th class="text-center">Koordinat</th>
                            <th class="text-center">Zona Saat Ini</th>
                            <th width="320">Ubah Zona</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($stores as $store)
                            <tr>
                                <td class="fw-semibold">{{ $store->store_code }}</td>
                                <td>{{ $store->store_name }}</td>
                                <td>{{ $store->city ?? '-' }}</td>
                                <td class="text-center small">
                                    {{ $store->latitude !== null && $store->longitude !== null
                                        ? number_format($store->latitude, 5, ',', '.') . ', ' . number_format($store->longitude, 5, ',', '.')
                                        : '-' }}
                                </td>
                                <td class="text-center">
                                    @if ($store->zone)
                                        <span class="badge bg-primary">{{ $store->zone->code }}</span>
                                        {{ $store->zone->name }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('supplier.zones.update', $store->id) }}"
                                        class="d-flex gap-2">
                                        @csrf
                                        <select name="zone_id" class="form-select form-select-sm">
                                            @foreach ($zones as $zone)
                                                <option value="{{ $zone->id }}"
                                                    @selected($store->zone_id === $zone->id)>
                                                    {{ $zone->code }} - {{ $zone->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm btn-primary">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada toko customer.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
