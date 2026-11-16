<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klinik Pratama Sehat Bersama</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f1f5f9] font-sans antialiased m-0 p-0">
    <div class="min-h-screen flex w-full">

        <!-- SIDEBAR GELAP (KIRI) -->
        <aside class="w-60 bg-[#0f172a] text-white flex-shrink-0 flex flex-col py-6 px-3 min-h-screen">
            <div class="px-3 mb-6">
                <span class="text-sm font-bold tracking-wide text-slate-200">Klinik Sehat Bersama</span>
            </div>

            <!-- Menu Navigasi Sesuai Role -->
            <nav class="space-y-2 flex-1">
                @if(auth()->check() && auth()->user()->role === 'dokter')
                    <a href="{{ route('dokter.antrian_poli') }}" 
                       class="block {{ request()->routeIs('dokter.antrian_poli') && !request('tab') ? 'bg-[#0ea5e9] text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }} text-sm font-medium px-4 py-2.5 rounded-lg transition">
                        Antrian Poli
                    </a>
                    <a href="{{ route('dokter.antrian_poli', ['tab' => 'pasien']) }}" 
                       class="block {{ request('tab') === 'pasien' ? 'bg-[#0ea5e9] text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }} text-sm font-medium px-4 py-2.5 rounded-lg transition">
                        Riwayat Pasien
                    </a>
                    <a href="{{ route('dokter.antrian_poli', ['tab' => 'obat']) }}" 
                       class="block {{ request('tab') === 'obat' ? 'bg-[#0ea5e9] text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }} text-sm font-medium px-4 py-2.5 rounded-lg transition">
                        Stok Batch Obat
                    </a>
                    <a href="{{ route('dokter.laporan') }}" 
                       class="block {{ request()->routeIs('dokter.laporan') ? 'bg-[#0ea5e9] text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }} text-sm font-medium px-4 py-2.5 rounded-lg transition">
                        Laporan Klinik
                    </a>
                @elseif(auth()->check() && auth()->user()->role === 'admin')
                    <a href="{{ route('admin.staf') }}" 
                       class="block {{ request()->routeIs('admin.staf') ? 'bg-[#0ea5e9] text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }} text-sm font-medium px-4 py-2.5 rounded-lg transition">
                        Manajemen Akun Staf
                    </a>
                @elseif(auth()->check() && auth()->user()->role === 'petugas')
                    <a href="{{ route('petugas.dashboard') }}" 
                       class="block {{ request()->routeIs('petugas.dashboard') ? 'bg-[#0ea5e9] text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }} text-sm font-medium px-4 py-2.5 rounded-lg transition">
                        Dashboard Petugas
                    </a>
                    <a href="{{ route('petugas.pasien.index') }}" 
                       class="block {{ request()->routeIs('petugas.pasien.*') ? 'bg-[#0ea5e9] text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }} text-sm font-medium px-4 py-2.5 rounded-lg transition">
                        Data Pasien
                    </a>
                @endif
            </nav>

            <!-- Tombol Logout -->
            <div class="pt-4 border-t border-slate-800 px-1 mt-auto">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left text-xs font-medium text-rose-400 hover:text-rose-300 hover:bg-slate-800/80 px-4 py-2.5 rounded-lg transition cursor-pointer">
                        Keluar / Logout
                    </button>
                </form>
            </div>
        </aside>

        <!-- AREA KONTEN KANAN -->
        <div class="flex-1 flex flex-col min-w-0">

            <!-- NAVBAR PUTIH (ATAS) -->
            <header class="bg-white h-16 border-b border-slate-200/70 px-6 flex items-center justify-end shrink-0">
                <div class="flex items-center space-x-3">
                    <span class="text-xs font-semibold text-slate-700">{{ auth()->user()->nama_lengkap ?? 'Staf' }}</span>
                    @if(auth()->check() && auth()->user()->role === 'dokter')
                        <span class="text-[11px] bg-sky-50 text-[#0ea5e9] font-bold px-2.5 py-0.5 rounded uppercase">
                            POLI {{ auth()->user()->poli ?? 'UMUM' }}
                        </span>
                    @endif
                    <span class="text-[11px] uppercase bg-slate-100 text-slate-700 font-bold px-2.5 py-0.5 rounded">{{ auth()->user()->role ?? '' }}</span>
                </div>
            </header>

            <!-- KONTEN UTAMA -->
            <main class="flex-1 p-6">
                @yield('content')
            </main>

        </div>
    </div>
</body>
</html>
