<?php

namespace App\Http\Controllers;

use App\Models\Obat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ObatController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $obats = Obat::when($search, function ($query, $search) {
            return $query->where(function ($q) use ($search) {
                $q->where('nama_obat', 'like', "%{$search}%");
                if (Schema::hasColumn('obats', 'kode_obat')) {
                    $q->orWhere('kode_obat', 'like', "%{$search}%");
                }
            });
        })
        ->orderBy('nama_obat')
        ->paginate(10);

        $batches = Schema::hasTable('stok_batches')
            ? DB::table('stok_batches')
                ->leftJoin('obats', 'stok_batches.obat_id', '=', 'obats.id')
                ->select('stok_batches.*', 'obats.nama_obat')
                ->orderBy('stok_batches.tanggal_kedaluwarsa')
                ->get()
            : collect();

        return view('dokter.obat_index', compact('obats', 'batches', 'search'));
    }

    public function storeObat(Request $request)
    {
        $request->validate([
            'kode_obat'  => 'nullable|string|max:50',
            'nama_obat'  => 'required|string|max:255',
            'satuan'     => 'required|string|max:50',
            'harga_jual' => 'required|integer|min:0',
            'stok'       => 'nullable|integer|min:0',
        ]);

        $payload = [
            'nama_obat' => $request->nama_obat,
        ];

        if (Schema::hasColumn('obats', 'kode_obat'))  $payload['kode_obat'] = $request->kode_obat ?: ('OBT-' . rand(100, 999));
        if (Schema::hasColumn('obats', 'satuan'))     $payload['satuan'] = $request->satuan;
        if (Schema::hasColumn('obats', 'harga_jual')) $payload['harga_jual'] = $request->harga_jual;
        if (Schema::hasColumn('obats', 'stok'))       $payload['stok'] = $request->stok ?? 0;

        Obat::create($payload);

        $route = 'dokter.obat.index';
        return redirect()->route($route)->with('success', 'Master obat baru berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $obat = \App\Models\Obat::findOrFail($id);

        $request->validate([
            'kode_obat'           => 'nullable|string|max:30',
            'nama_obat'           => 'required|string|max:255',
            'satuan'              => 'required|string|max:50',
            'harga_jual'          => 'required|numeric|min:0',
            'stok'                => 'nullable|integer|min:0',
            'nomor_batch'         => 'nullable|string|max:50',
            'tanggal_kedaluwarsa' => 'nullable|date',
        ]);

        $kodeObat = trim((string) $request->input('kode_obat'))
            ?: ($obat->kode_obat ?: ('OBT-' . str_pad($obat->id, 3, '0', STR_PAD_LEFT)));

        $obat->kode_obat  = $kodeObat;
        $obat->nama_obat  = $request->nama_obat;
        $obat->satuan     = $request->satuan;
        $obat->harga_jual = (int) $request->harga_jual;

        if ($request->filled('stok') || $request->has('stok')) {
            $targetStok = max(0, (int) $request->input('stok', 0));
            $obat->stok = $targetStok;

            if (Schema::hasTable('stok_batches')) {
                $batches = DB::table('stok_batches')
                    ->where('obat_id', $obat->id)
                    ->whereDate('tanggal_kedaluwarsa', '>=', now()->toDateString())
                    ->orderBy('tanggal_kedaluwarsa', 'asc')
                    ->get();

                $currentStok = (int) $batches->sum('stok');
                $expInput = $request->input('tanggal_kedaluwarsa');
                $batchInput = trim((string) $request->input('nomor_batch'));

                if ($targetStok > $currentStok) {
                    $selisih = $targetStok - $currentStok;
                    if ($batches->isNotEmpty() && empty($expInput) && empty($batchInput)) {
                        $first = $batches->first();
                        DB::table('stok_batches')->where('id', $first->id)->update([
                            'stok'       => $first->stok + $selisih,
                            'updated_at' => now(),
                        ]);
                    } else {
                        DB::table('stok_batches')->insert([
                            'obat_id'             => $obat->id,
                            'nomor_batch'         => $batchInput ?: ('BCH-' . date('Ymd') . '-' . rand(100, 999)),
                            'stok'                => $selisih,
                            'tanggal_kedaluwarsa' => $expInput ?: now()->addYear()->toDateString(),
                            'created_at'          => now(),
                            'updated_at'          => now(),
                        ]);
                    }
                } elseif ($targetStok < $currentStok) {
                    $kurang = $currentStok - $targetStok;
                    foreach ($batches as $b) {
                        if ($kurang <= 0) break;
                        $potong = min($b->stok, $kurang);
                        DB::table('stok_batches')->where('id', $b->id)->update([
                            'stok'       => $b->stok - $potong,
                            'updated_at' => now(),
                        ]);
                        $kurang -= $potong;
                    }
                } elseif (!empty($expInput) && $batches->isNotEmpty()) {
                    DB::table('stok_batches')->where('id', $batches->first()->id)->update([
                        'tanggal_kedaluwarsa' => $expInput,
                        'updated_at'          => now(),
                    ]);
                }
            }
        }

        $obat->save();

        return back()->with('success', "Data & stok {$obat->nama_obat} ({$kodeObat}) berhasil diperbarui.");
    }

    public function updateHarga(Request $request, $id)
    {
        $request->validate(['harga_jual' => 'required|integer|min:0']);
        Obat::findOrFail($id)->update(['harga_jual' => $request->harga_jual]);

        $route = 'dokter.obat.index';
        return redirect()->route($route)->with('success', 'Harga jual obat berhasil diperbarui.');
    }

    public function storeBatch(Request $request)
    {
        $request->validate([
            'obat_id'             => 'required|exists:obats,id',
            'nomor_batch'         => 'required|string|max:100',
            'stok'                => 'required|integer|min:1',
            'tanggal_kedaluwarsa' => 'required|date',
        ]);

        if (Schema::hasTable('stok_batches')) {
            DB::table('stok_batches')->insert([
                'obat_id'             => $request->obat_id,
                'nomor_batch'         => $request->nomor_batch,
                'stok'                => $request->stok,
                'tanggal_kedaluwarsa' => $request->tanggal_kedaluwarsa,
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);

            if (Schema::hasColumn('obats', 'stok')) {
                $totalStok = DB::table('stok_batches')->where('obat_id', $request->obat_id)->sum('stok');
                Obat::where('id', $request->obat_id)->update(['stok' => $totalStok]);
            }
        }

        $route = 'dokter.obat.index';
        return redirect()->route($route)->with('success', 'Stok batch FEFO berhasil ditambahkan.');
    }

    public function destroy($id)
    {
        Obat::findOrFail($id)->delete();
        if (Schema::hasTable('stok_batches')) {
            DB::table('stok_batches')->where('obat_id', $id)->delete();
        }

        $route = 'dokter.obat.index';
        return redirect()->route($route)->with('success', 'Data obat berhasil dihapus.');
    }
}
