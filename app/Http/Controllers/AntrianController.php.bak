<?php

namespace App\Http\Controllers;

use App\Models\Antrian;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AntrianController extends Controller
{
    public function index()
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $antrians = Antrian::with('pasien')->whereDate('created_at', $today)->orderBy('id', 'desc')->get();

        return view('petugas.antrian_index', compact('antrians'));
    }

    public function store(Request $request)
    {
        $pasienData = $request->filled('pasien_id')
            ? DB::table('pasiens')->where('id', $request->input('pasien_id'))->first()
            : null;

        if (!$request->filled('jenis_pasien')) {
            $request->merge([
                'jenis_pasien' => $pasienData->jenis_pasien ?? 'Umum',
            ]);
        }

        $request->validate([
            'pasien_id'    => 'required|exists:pasiens,id',
            'poli'         => 'required|string|max:100',
            'keluhan'      => 'nullable|string|max:500',
            'jenis_pasien' => 'nullable|string|max:30',
        ]);

        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $activeQueue = Antrian::where('pasien_id', $request->pasien_id)
            ->whereDate('created_at', $today)
            ->whereIn('status', ['menunggu', 'diperiksa', 'menunggu_obat'])
            ->first();

        if ($activeQueue) {
            return back()->withErrors(['error' => 'Pasien ini sudah memiliki nomor antrean aktif hari ini (' . $activeQueue->nomor_antrian . ').']);
        }

        $poliClean = strtolower(trim($request->poli));
        if (str_contains($poliClean, 'umum')) {
            $prefix = 'U-';
        } elseif (str_contains($poliClean, 'gigi')) {
            $prefix = 'G-';
        } else {
            $namaSingkat = preg_replace('/^poli\s+/i', '', trim($request->poli));
            $prefix = strtoupper(substr($namaSingkat, 0, 1) ?: 'A') . '-';
        }

        $lastQueue = Antrian::where('nomor_antrian', 'like', $prefix . '%')
            ->whereDate('created_at', $today)
            ->orderBy('id', 'desc')
            ->first();

        $netNumber = 1;
        if ($lastQueue) {
            $lastNumber = (int) substr($lastQueue->nomor_antrian, strlen($prefix));
            $netNumber = $lastNumber + 1;
        }
        $nomorAntrian = $prefix . str_pad($netNumber, 3, '0', STR_PAD_LEFT);

        $payload = [
            'pasien_id'     => $request->pasien_id,
            'poli'          => $request->poli,
            'nomor_antrian' => $nomorAntrian,
            'status'        => 'menunggu',
        ];

        if (Schema::hasColumn('antrian', 'keluhan')) {
            $payload['keluhan'] = $request->input('keluhan');
        }
        if (Schema::hasColumn('antrian', 'jenis_pasien')) {
            $payload['jenis_pasien'] = $request->input('jenis_pasien', 'Umum');
        }
        if (Schema::hasColumn('antrian', 'jenis_Kelamin')) {
            $payload['jenis_Kelamin'] = $request->input('jenis_kelamin') ?? ($pasienData->jenis_kelamin ?? $pasienData->jenis_Kelamin ?? null);
        } elseif (Schema::hasColumn('antrian', 'jenis_kelamin')) {
            $payload['jenis_kelamin'] = $request->input('jenis_kelamin') ?? ($pasienData->jenis_kelamin ?? null);
        }

        Antrian::create($payload);

        return redirect()->back()->with('success', 'Antrean berhasil dibuat dengan nomor: ' . $nomorAntrian);
    }

    public function updateStatus(Request $request, $id)
    {
        $antrian = Antrian::findOrFail($id);

        $request->validate([
            'status' => 'required|in:menunggu,diproses,diperiksa,menunggu_obat,selesai,batal',
        ]);

        $antrian->update([
            'status' => $request->status,
        ]);

        return redirect()->back()->with('success', 'Status antrean berhasil diperbarui menjadi ' . $request->status);
    }

    public function update(Request $request, $id)
    {
        return $this->updateStatus($request, $id);
    }
}
