<?php

namespace App\Http\Controllers;

use App\Models\Sparepart;
use App\Services\TireSizeParser;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class SparepartController extends Controller
{
    public function __construct(private TireSizeParser $parser)
    {
    }

    public function index()
    {
        return view('spareparts.index');
    }

    public function getData()
    {
        $spareparts = Sparepart::query();

        return DataTables::of($spareparts)
            ->addIndexColumn()
            ->setRowId('id')
            ->addColumn('formatted_weight', fn ($p) => $p->weight.' kg')
            ->addColumn('formatted_diameter', fn ($p) => $p->outer_diameter_mm
                ? number_format((float) $p->outer_diameter_mm, 1, ',', '.').' mm'
                : '-')
            ->addColumn('formatted_volume', fn ($p) => $p->volume_m3
                ? number_format((float) $p->volume_m3, 4, ',', '.').' m3'
                : '-')
            ->addColumn('formatted_price', fn ($p) => $p->price ? 'Rp '.number_format($p->price, 0, ',', '.') : '-')
            ->addColumn('action', function ($p) {
                return '
                    <button class="btn btn-sm btn-warning edit-btn" data-id="'.$p->id.'"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-danger delete-btn" data-id="'.$p->id.'"><i class="bi bi-trash"></i></button>
                ';
            })
            ->rawColumns(['action'])
            ->toJson();
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);

        $sparepart = Sparepart::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Sparepart berhasil ditambahkan!',
            'data' => $sparepart,
        ]);
    }

    public function show($id)
    {
        $sparepart = Sparepart::findOrFail($id);

        return response()->json($sparepart);
    }

    public function update(Request $request, $id)
    {
        $sparepart = Sparepart::findOrFail($id);

        $sparepart->update($this->validatePayload($request));

        return response()->json([
            'success' => true,
            'message' => 'Sparepart berhasil diperbarui!',
            'data' => $sparepart->fresh(),
        ]);
    }

    public function destroy($id)
    {
        $sparepart = Sparepart::findOrFail($id);

        try {
            $sparepart->delete();
        } catch (QueryException $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Sparepart tidak dapat dihapus karena sudah dipakai pada order.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Sparepart berhasil dihapus!',
        ]);
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'brand' => 'nullable|string|max:50',
            'size' => ['required', 'string', 'max:30', function ($attribute, $value, $fail) {
                if (! $this->parser->isValid($value)) {
                    $fail('Format ukuran harus seperti 80/90-14 (lebar/rasio-rim).');
                }
            }],
            'type' => 'required|in:tubetype,tubeless',
            'weight' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'price' => 'nullable|numeric|min:0',
        ]);
    }
}
