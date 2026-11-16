@extends('layout.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-base font-bold text-slate-800">Pemeriksaan, Diagnosis & Resep Obat</h1>
            <p class="text-xs text-slate-400">
                No. Antrian: <span class="font-bold text-[#0ea5e9]">{{ $antrian->no_antrian ?? '-' }}</span> &bull;
                Pasien: <span class="font-semibold text-slate-700">{{ $antrian->nama_pasien ?? $antrian->pasien->nama ?? '-' }}</span>
                ({{ strtoupper($antrian->jenis_pasien ?? 'UMUM') }})
            </p>
        </div>
        <a href="{{ route('dokter.antrian_poli') }}"
           class="bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold px-4 py-2 rounded-lg transition">
            &larr; Kembali
        </a>
    </div>

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-lg text-sm">
            {{ session('error') }}
        </div>
    @endif

    <form action="{{ route('dokter.rekam_medis.store', $antrian->id ?? $id) }}" method="POST"
          class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-6 space-y-5">
        @csrf

        <!-- Keluhan & Diagnosis -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Keluhan Pasien</label>
                <textarea name="keluhan" rows="3" required
                    class="w-full border border-slate-200 rounded-lg px-3.5 py-2 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9]">{{ old('keluhan', $antrian->keluhan ?? '') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Diagnosis Dokter <span class="text-rose-500">*</span></label>
                <textarea name="diagnosis" rows="3" required placeholder="Tuliskan hasil pemeriksaan dan diagnosis..."
                    class="w-full border border-slate-200 rounded-lg px-3.5 py-2 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9]">{{ old('diagnosis') }}</textarea>
            </div>
        </div>

        <!-- Resep Multi-Obat (Opsional jika tanpa resep, tetap lanjut ke Menunggu Obat) -->
        <div class="border-t border-slate-100 pt-4">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700">Resep Obat (Bisa Lebih dari Satu)</h2>
                    <p class="text-[11px] text-slate-400">Dokter tetap dapat meresepkan obat yang stoknya menipis; ketersediaan batch FEFO dicek saat penyerahan di apotek.</p>
                </div>
                <button type="button" onclick="tambahBarisObat()"
                    class="bg-sky-50 hover:bg-[#0ea5e9] text-[#0ea5e9] hover:text-white text-xs font-semibold px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                    + Tambah Obat
                </button>
            </div>

            <div id="containerResep" class="space-y-2.5">
                <div class="grid grid-cols-12 gap-2.5 items-center baris-resep">
                    <div class="col-span-6">
                        <select name="obat_id[]" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9]">
                            <option value="">-- Pilih Obat (Kosongkan jika tanpa resep) --</option>
                            @foreach($daftarObat as $obat)
                                <option value="{{ $obat->id ?? $obat->id_obat }}">
                                    {{ $obat->nama_obat }} (Stok: {{ $obat->stok ?? 0 }} {{ $obat->satuan ?? '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2">
                        <input type="number" name="jumlah[]" min="1" placeholder="Jml"
                            class="w-full border border-slate-200 rounded-lg px-3 py-2 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9]">
                    </div>
                    <div class="col-span-3">
                        <input type="text" name="aturan_pakai[]" placeholder="Aturan (mis: 3x1)"
                            class="w-full border border-slate-200 rounded-lg px-3 py-2 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9]">
                    </div>
                    <div class="col-span-1 text-right">
                        <button type="button" onclick="hapusBarisObat(this)" class="text-xs text-rose-500 hover:text-rose-700 font-bold px-2 py-1 cursor-pointer">&times;</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
            <button type="submit"
                class="bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-xs font-semibold px-6 py-2.5 rounded-lg shadow-xs transition cursor-pointer">
                Simpan Pemeriksaan &rarr; Kirim ke Apotek (Menunggu Obat)
            </button>
        </div>
    </form>

</div>

<script>
    function tambahBarisObat() {
        const container = document.getElementById('containerResep');
        const firstRow = container.querySelector('.baris-resep');
        const clone = firstRow.cloneNode(true);
        clone.querySelectorAll('input').forEach(i => i.value = '');
        clone.querySelector('select').selectedIndex = 0;
        container.appendChild(clone);
    }

    function hapusBarisObat(btn) {
        const container = document.getElementById('containerResep');
        if (container.querySelectorAll('.baris-resep').length > 1) {
            btn.closest('.baris-resep').remove();
        }
    }
</script>
@endsection
