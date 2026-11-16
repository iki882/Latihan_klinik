<?php

namespace App\Http\Controllers;

use App\Models\Pasien;
use Illuminate\Http\Request;

class PasienController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $pasiens = Pasien::when($search, function ($query, $search) {
            return $query->where('nama', 'like', "%{$search}%")
                ->orWhere('nik', 'like', "%{$search}%")
                ->orWhere('no_rm', 'like', "%{$search}%");
        })
            ->latest()
            ->paginate(10);

        return view('laporan.index', compact('pasiens', 'search'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'no_rm' => 'nullable|string|max:50|unique:pasiens,no_rm',
            'nama' => 'required|string|max:255',
            'nik' => 'required|digits:16|unique:pasiens,nik',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'required|in:L,P',
            'alamat' => 'nullable|string',
            'telepon' => 'nullable|string|max:15',
            'jenis_pasien' => 'required|in:Umum,BPJS',
        ], [
            'nik.digits' => 'NIK harus sesuai dengan 16 angka.',
            'nik.unique' => 'NIK sudah terdaftar pada pasien.',
            'no_rm.unique' => 'No. RM sudah digunakan pasien lain.',
        ]);

        if ($request->filled('no_rm')) {
            $noRm = $request->no_rm;
        } else {
            $lastPasien = Pasien::orderBy('id', 'desc')->first();
            $nextId = $lastPasien ? $lastPasien->id + 1 : 1;
            $noRm = 'RM-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);
        }

        Pasien::create([
            'no_rm' => $noRm,
            'nama' => ucwords(strtolower($request->nama)),
            'nik' => $request->nik,
            'tanggal_lahir' => $request->tanggal_lahir,
            'jenis_kelamin' => $request->jenis_kelamin,
            'alamat' => $request->alamat,
            'telepon' => $request->telepon,
            'jenis_pasien' => $request->jenis_pasien,
        ]);

        return redirect()->route('dashboard')->with('success', 'Pasien baru berhasil didaftarkan dengan No. RM: ' . $noRm);
    }

    public function update(Request $request, $id)
    {
        $pasien = Pasien::findOrFail($id);

        $request->validate([
            'nama' => 'required|string|max:255',
            'nik' => 'required|digits:16|unique:pasiens,nik,' . $id,
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'required|in:L,P',
            'alamat' => 'nullable|string',
            'telepon' => 'nullable|string|max:15',
            'jenis_pasien' => 'required|in:Umum,BPJS',
        ]);

        $pasien->update([
            'nama' => ucwords(strtolower($request->nama)),
            'nik' => $request->nik,
            'tanggal_lahir' => $request->tanggal_lahir,
            'jenis_kelamin' => $request->jenis_kelamin,
            'alamat' => $request->alamat,
            'telepon' => $request->telepon,
            'jenis_pasien' => $request->jenis_pasien,
        ]);

        return redirect()->route('dashboard')->with('success', 'Data pasien telah diperbarui.');
    }
}