@extends('layouts.app')

@section('content')
    <div class="container py-4">

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        {{-- HEADER --}}
        <div class="d-flex align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">
                    <i class="bi bi-inbox me-1"></i> Order Masuk
                </h4>
                <small class="text-muted">Urut prioritas fuzzy: Mendesak dulu, lalu skor tertinggi</small>
            </div>
        </div>

        {{-- FILTER --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="bi bi-filter"></i> Filter Data</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label for="start_date" class="form-label small fw-semibold">Tanggal Mulai:</label>
                        <input type="date" id="start_date" class="form-control form-control-sm">
                    </div>

                    <div class="col-md-3">
                        <label for="end_date" class="form-label small fw-semibold">Tanggal Akhir:</label>
                        <input type="date" id="end_date" class="form-control form-control-sm">
                    </div>

                    <div class="col-md-2">
                        <label for="priority_label" class="form-label small fw-semibold">Prioritas:</label>
                        <select id="priority_label" class="form-select form-select-sm">
                            <option value="">-- Semua --</option>
                            <option value="Mendesak">Mendesak</option>
                            <option value="Tinggi">Tinggi</option>
                            <option value="Sedang">Sedang</option>
                            <option value="Rendah">Rendah</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="status" class="form-label small fw-semibold">Status Order:</label>
                        <select id="status" class="form-select form-select-sm">
                            <option value="">-- Semua --</option>
                            <option value="submitted">Menunggu</option>
                            <option value="processed">Diproses</option>
                            <option value="shipped">Dikirim</option>
                            <option value="completed">Selesai</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="store_id" class="form-label small fw-semibold">Toko:</label>
                        <select id="store_id" class="form-select form-select-sm">
                            <option value="">-- Semua Toko --</option>
                            @foreach ($stores as $store)
                                <option value="{{ $store->id }}">{{ $store->store_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-12 d-flex justify-content-end gap-2">
                        <button type="button" id="btn-reset" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset Filter
                        </button>
                        <button type="button" id="btn-filter" class="btn btn-primary btn-sm px-4">
                            <i class="bi bi-search"></i> Terapkan Filter
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- TABLE --}}
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex my-3 flex-row-reverse align-items-center gap-2">
                    <a href="{{ route('supplier.delivery-plan.index') }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-truck"></i> Rencana Pengiriman
                    </a>
                    <button id="process-all-btn" class="btn btn-success btn-sm">
                        <i class="bi bi-arrow-repeat"></i> Hitung Prioritas Semua
                    </button>
                </div>

                <table id="shipments-table" class="table table-hover align-middle mb-0" style="width:100%">
                    <thead class="bg-light">
                        <tr>
                            <th>Kode Order</th>
                            <th>Toko</th>
                            <th>Kota</th>
                            <th class="text-center">Zona</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Prioritas</th>
                            <th class="text-center">Skor</th>
                            <th class="text-center">Tunggu (jam)</th>
                            <th class="text-center">Ongkir</th>
                            <th class="text-center" width="170">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script src="/assets/dist/libs/jquery/jquery.min.js"></script>
<script src="/assets/dist/libs/datatables/jquery.dataTables.min.js"></script>
<script src="/assets/dist/libs/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="/assets/dist/libs/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="/assets/dist/libs/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
<script src="/assets/dist/libs/datatables-buttons/js/dataTables.buttons.min.js"></script>
<script src="/assets/dist/libs/datatables-buttons/js/buttons.bootstrap4.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="/assets/dist/libs/jszip/jszip.min.js"></script>
<script src="/assets/dist/libs/pdfmake/pdfmake.min.js"></script>
<script src="/assets/dist/libs/pdfmake/vfs_fonts.js"></script>

<script>
$(document).ready(function(){
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    let table = $('#shipments-table').DataTable({
        processing: true,
        serverSide: true,
        dom: "<'row mb-3'<'col-md-6'B><'col-md-6'f>>" +
             "<'row'<'col-md-12'tr>>" +
             "<'row mt-3'<'col-md-5'i><'col-md-7'p>>",
        buttons: [
            {
                extend: 'pdfHtml5',
                text: '<i class="bi bi-file-earmark-pdf"></i> Cetak Laporan Prioritas',
                className: 'btn btn-danger btn-sm',
                orientation: 'landscape',
                pageSize: 'A4',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6, 7]
                },
                customize: function (doc) {
                    if (typeof pdfMake !== 'undefined' && typeof pdfMake.vfs === 'undefined' && typeof pdfFonts !== 'undefined') {
                        pdfMake.vfs = pdfFonts.pdfMake.vfs;
                    }

                    doc.defaultStyle.fontSize = 9;
                    doc.styles.tableHeader.fontSize = 10;
                    doc.styles.tableHeader.fillColor = '#343a40';
                    doc.styles.tableHeader.alignment = 'center';

                    doc.content.splice(0, 0, {
                        text: 'LAPORAN RESMI PRIORITAS PENGIRIMAN ORDER (FUZZY SUGENO)',
                        fontSize: 14,
                        bold: true,
                        alignment: 'center',
                        margin: [0, 0, 0, 5]
                    }, {
                        text: 'PT Jateng Top - Dicetak pada: ' + new Date().toLocaleString('id-ID'),
                        fontSize: 8,
                        italics: true,
                        alignment: 'center',
                        margin: [0, 0, 0, 15]
                    });

                    if (doc.content[2] && doc.content[2].table) {
                        doc.content[2].table.widths = ['12%', '18%', '10%', '6%', '9%', '9%', '7%', '8%', '10%'];
                    }

                    doc['footer'] = function(currentPage, pageCount) {
                        return {
                            text: 'Halaman ' + currentPage.toString() + ' dari ' + pageCount.toString(),
                            alignment: 'right',
                            fontSize: 8,
                            margin: [20, 10, 20, 0]
                        };
                    };
                }
            }
        ],
        ajax: {
            url: "{{ route('shipments.data') }}",
            data: function (d) {
                d.start_date = $('#start_date').val();
                d.end_date = $('#end_date').val();
                d.priority_label = $('#priority_label').val();
                d.status = $('#status').val();
                d.store_id = $('#store_id').val();
            }
        },
        order: [],
        columns: [
            { data: 'order_code', name: 'order_code', className: 'fw-semibold text-primary' },
            { data: 'store_name', name: 'store.store_name', orderable: false },
            { data: 'city', name: 'store.city', orderable: false },
            { data: 'zone', name: 'zone', className: 'text-center', orderable: false, searchable: false },
            { data: 'status_badge', name: 'status', className: 'text-center', orderable: false, searchable: false },
            { data: 'priority_badge', name: 'priority_label', className: 'text-center', orderable: false, searchable: false },
            { data: 'fuzzy_score', name: 'fuzzy_score', className: 'text-center', orderable: false },
            { data: 'waiting', name: 'waiting', className: 'text-center', orderable: false, searchable: false },
            { data: 'shipping_cost', name: 'shipping_cost', className: 'text-center', orderable: false, searchable: false },
            { data: 'action', name: 'action', className: 'text-center', orderable: false, searchable: false }
        ]
    });

    $('#btn-filter').click(function() {
        table.draw();
    });

    $('#btn-reset').click(function() {
        $('#start_date').val('');
        $('#end_date').val('');
        $('#priority_label').val('');
        $('#status').val('');
        $('#store_id').val('');
        table.draw();
    });

    // Hitung prioritas satu order (server-side).
    $('#shipments-table').on('click', '.process-btn', function() {
        let btn = $(this);
        let orderId = btn.data('id');
        let row = btn.closest('tr');

        btn.prop('disabled', true).text('Menghitung...');
        row.find('.status-text').text('Menghitung');

        $.ajax({
            url: `/supplier/orders/${orderId}/process`,
            type: 'POST',
            dataType: 'json',
            success: function() {
                table.ajax.reload(null, false);
            },
            error: function() {
                btn.prop('disabled', false).text('Hitung Prioritas');
                alert('Gagal menghitung prioritas order ini.');
            }
        });
    });

    // Hitung prioritas semua order (satu endpoint, satu transaksi).
    $('#process-all-btn').click(function() {
        let btn = $(this);

        btn.prop('disabled', true).html('<i class="bi bi-hourglass-split"></i> Menghitung...');

        $.ajax({
            url: "{{ route('supplier.orders.processAll') }}",
            type: 'POST',
            dataType: 'json',
            success: function(response) {
                alert(response.message);
                table.ajax.reload(null, false);
            },
            error: function(xhr) {
                alert('Gagal menghitung prioritas: ' + (xhr.responseJSON?.message ?? 'kesalahan server'));
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="bi bi-arrow-repeat"></i> Hitung Prioritas Semua');
            }
        });
    });
});
</script>
@endsection
