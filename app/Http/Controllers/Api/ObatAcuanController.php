<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Obat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ObatAcuanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if (!Schema::hasTable('obats')) {
            return response()->json([
                'success' => true,
                'message' => 'Data obat berhasil diambil',
                'data'    => [],
            ]);
        }

        $keyword  = $request->query('q') ?? $request->query('search') ?? $request->query('nama');
        $tersedia = $request->boolean('tersedia');

        $query = Obat::query();

        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                if (Schema::hasColumn('obats', 'nama_obat')) {
                    $q->where('nama_obat', 'like', "%{$keyword}%");
                }
                if (Schema::hasColumn('obats', 'kode_obat')) {
                    $q->orWhere('kode_obat', 'like', "%{$keyword}%");
                }
                if (Schema::hasColumn('obats', 'kategori')) {
                    $q->orWhere('kategori', 'like', "%{$keyword}%");
                }
            });
        }

        if ($tersedia && Schema::hasColumn('obats', 'stok')) {
            $query->where('stok', '>', 0);
        }

        if (Schema::hasColumn('obats', 'nama_obat')) {
            $query->orderBy('nama_obat');
        }

        $obats = $query->get();

        $batchesByObat = Schema::hasTable('stok_batches')
            ? DB::table('stok_batches')
                ->where('stok', '>', 0)
                ->orderBy('tanggal_kedaluwarsa')
                ->get()
                ->groupBy('obat_id')
            : collect();

        $data = $obats->map(function ($obat) use ($batchesByObat) {
            $batches = ($batchesByObat->get($obat->id) ?? collect())->map(function ($b) {
                return [
                    'nomor_batch'         => $b->nomor_batch,
                    'stok'                => (int) $b->stok,
                    'tanggal_kedaluwarsa' => $b->tanggal_kedaluwarsa,
                ];
            })->values();

            return [
                'id'         => $obat->id,
                'kode_obat'  => $obat->kode_obat ?? null,
                'nama_obat'  => $obat->nama_obat ?? null,
                'kategori'   => $obat->kategori ?? ($obat->jenis_obat ?? 'Umum'),
                'satuan'     => $obat->satuan ?? 'Tablet',
                'harga_jual' => (int) ($obat->harga_jual ?? 0),
                'stok'       => (int) ($obat->stok ?? 0),
                'batch_fefo' => $batches,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'Data obat berhasil diambil',
            'data'    => $data,
        ]);
    }
}
