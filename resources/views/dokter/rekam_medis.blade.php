@extends('layout.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-base font-bold text-slate-800">Pemeriksaan, Diagnosis & Resep Obat</h1>
            <p class="text-xs text-slate-400">
                No. Antrian: <span class="font-bold text-[#0ea5e9]">{{ ($antrian->nomor_antrian ?? $antrian->no_antrian) ?? '-' }}</span> &bull;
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

    <form action="{{ route('dokter.rekam_medis.store', ($id ?? $antrian?->id ?? 0)) }}" method="POST"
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
            
        <div class="mt-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
            <label for="status_antrian" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                Tentukan Status Antrian Setelah Pemeriksaan (Manual)
            </label>
            <select name="status_antrian" id="status_antrian" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 focus:border-sky-500 focus:outline-none">
                <option value="menunggu_obat" selected>Menunggu Obat (Kirim Resep ke Petugas Obat)</option>
                <option value="diproses">Sedang Diproses (Masih Dalam Tindakan Poli)</option>
                <option value="selesai">Selesai (Konsultasi Selesai Tanpa Obat)</option>
            </select>
        </div>
        <button type="submit"
                class="bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-xs font-semibold px-6 py-2.5 rounded-lg shadow-xs transition cursor-pointer">
                Simpan Diagnosis & Kirim Resep Obat ke Petugas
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

<!-- Panel Referensi Obat Acuan (Tersambung ke GET /api/klinik/obat-acuan) -->
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pb-8">
    <div class="bg-sky-50/70 border border-sky-200 rounded-2xl p-5 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
            <div>
                <h3 class="text-sm font-bold text-gray-900">Katalog Obat Acuan Klinik (Live API)</h3>
                <p class="text-xs text-gray-600">Data diambil langsung dari endpoint <code class="bg-white px-1.5 py-0.5 rounded border text-sky-700">GET /api/klinik/obat-acuan</code></p>
            </div>
            <span id="status_api_obat" class="text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 w-fit">Memuat API...</span>
        </div>

        <input type="text" id="filter_api_obat" placeholder="Ketik nama obat, kode, atau kategori untuk mencari via API..."
               class="w-full bg-white border border-sky-200 rounded-xl px-3.5 py-2 text-sm mb-3 focus:ring-2 focus:ring-sky-500">

        <div class="overflow-x-auto bg-white rounded-xl border border-gray-200 max-h-60">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50 sticky top-0">
                    <tr>
                        <th class="px-3 py-2 text-left font-bold text-gray-600">NAMA OBAT</th>
                        <th class="px-3 py-2 text-left font-bold text-gray-600">KATEGORI</th>
                        <th class="px-3 py-2 text-left font-bold text-gray-600">SATUAN</th>
                        <th class="px-3 py-2 text-left font-bold text-gray-600">HARGA</th>
                        <th class="px-3 py-2 text-left font-bold text-gray-600">STOK</th>
                    </tr>
                </thead>
                <tbody id="tabel_api_obat" class="divide-y divide-gray-100">
                    <tr><td colspan="5" class="px-3 py-4 text-center text-gray-400">Menghubungkan ke server API...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const inputFilter = document.getElementById('filter_api_obat');
    const tbody = document.getElementById('tabel_api_obat');
    const badge = document.getElementById('status_api_obat');

    async function loadObatAcuan(q = '') {
        try {
            const response = await fetch(`/api/klinik/obat-acuan?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const result = await response.json();

            if (result.success) {
                badge.textContent = `Terhubung (${result.data.length} obat)`;
                badge.className = 'text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 w-fit';

                if (!result.data.length) {
                    tbody.innerHTML = '<tr><td colspan="5" class="px-3 py-4 text-center text-gray-400">Tidak ada data obat ditemukan.</td></tr>';
                    return;
                }

                tbody.innerHTML = result.data.map(item => `
                    <tr class="hover:bg-sky-50/50">
                        <td class="px-3 py-2 font-semibold text-gray-900">${item.nama_obat ?? '-'}</td>
                        <td class="px-3 py-2 text-gray-600">${item.kategori ?? 'Umum'}</td>
                        <td class="px-3 py-2 text-gray-600">${item.satuan ?? 'Tablet'}</td>
                        <td class="px-3 py-2 text-gray-800">Rp ${Number(item.harga_jual ?? 0).toLocaleString('id-ID')}</td>
                        <td class="px-3 py-2 font-bold ${item.stok <= 5 ? 'text-red-600' : 'text-emerald-700'}">${item.stok ?? 0}</td>
                    </tr>
                `).join('');
            }
        } catch (error) {
            badge.textContent = 'Gagal terhubung';
            badge.className = 'text-xs font-semibold px-2.5 py-1 rounded-full bg-red-100 text-red-800 w-fit';
            tbody.innerHTML = '<tr><td colspan="5" class="px-3 py-4 text-center text-red-500">Gagal mengambil data dari API.</td></tr>';
        }
    }

    loadObatAcuan();
    inputFilter.addEventListener('input', (e) => loadObatAcuan(e.target.value));
});
</script>
@endsection
