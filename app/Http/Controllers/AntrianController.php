<?php

namespace App\Http\Controllers;

use App\Models\Antrian;
use App\Models\Pasien;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AntrianController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        // Perbaikan: Gunakan variabel $antrians (plural) agar cocok dengan compact
        $antrians = Antrian::with('pasien')->whereDate('created_at', $today)->get();

        return view('petugas.antrian_index', compact('antrians'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'pasien_id' => 'required|exists:pasiens,id', // Perbaikan: pasie_id -> pasien_id
            'poli' => 'required|in:Umum,Gigi',
            'jenis_pasien' => 'required|in:Umum,BPJS',
        ]);

        $today = Carbon::today();

        // Aturan pasien hanya boleh mempunyai satu antrean aktif per harinya
        $activeQueue = Antrian::where('pasien_id', $request->pasien_id)
            ->whereDate('created_at', $today)
            ->whereIn('status', ['menunggu', 'diperiksa', 'menunggu_obat']) // Perbaikan: tambahkan tanda ->
            ->first();

        if ($activeQueue) {
            return back()->withErrors(['error' => 'Pasien ini sudah memiliki nomor antrean aktif hari ini. Satu pasien hanya boleh memiliki satu antrean aktif dalam satu hari.']);
        }

        // Reset tiap hari untuk nomor antrian pasien
        $prefix = $request->poli == 'Umum' ? 'U-' : 'G-';
        $lastQueue = Antrian::where('poli', $request->poli)
            ->whereDate('created_at', $today)
            ->orderBy('id', 'desc')
            ->first();

        $netNumber = 1;
        if ($lastQueue) {
            $lastNumber = (int) substr($lastQueue->nomor_antrian, 2);
            $netNumber = $lastNumber + 1;
        }
        $nomorAntrian = $prefix.str_pad($netNumber, 3, '0', STR_PAD_LEFT);

        Antrian::create([
            'pasien_id' => $request->pasien_id,
            'poli' => $request->poli,
            'nomor_antrian' => $nomorAntrian,
            'jenis_kelamin' => $request->jenis_kelamin,
            'status' => 'menunggu',
        ]);

        return redirect()->back()->with('success', 'Antrean berhasil dibuat dengan nomor: '.$nomorAntrian);
    }

    // Mengubah status antrean
    public function updateStatus(Request $request, $id)
    {
        $antrian = Antrian::findOrFail($id); // Perbaikan: findOrFail dan penulisan variabel

        $request->validate([
            'status' => 'required|in:menunggu,diperiksa,menunggu_obat,selesai,batal',
        ]);

        $antrian->update([
            'status' => $request->status, // Perbaikan: gunakan $request->status
        ]);

        return redirect()->back()->with('success', 'Status antrean berhasil diperbarui menjadi '.$request->status);
    }
}
