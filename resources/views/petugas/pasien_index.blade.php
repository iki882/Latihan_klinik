@extends ('layout.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="flex justify-between items-center mb-6">
        <div class="text-2xl font-bold text-gray-800">Manajemen Pendaftaran & Data Pasien</div>
    </div>

    @if (session('success'))
    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role=alert>
        <span class="block sm:inline">{{ session('success') }}</span>
    </div>
    @endif

    @if ($errors->any())
    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative">
        <ul class=" list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{$error}}</li>
                @endforeach
        </ul>
    </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-lg shadow-md:col-span-1">
            <h2 class=" text-lg font-semibold mb-4 text-gray-700 border-b pb-2">Form Pendaftaran Pasien</h2>

            <form action="{{ route('pasien.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="nama" value="{{ old('nama') }}" class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-blue-500" required>
                </div>
                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 nb-1">NIK (16 digits)</label>
                    <input type="text" name="nik" value="{{ old('nik') }}" maxlength="16" class="w-full  border border-gray-300 rounded px-3 py-2 text-2 text-sm focus:ring-blue-500"required>   
                </div>
                <div class="mb-3">
                    <Label class="block text-sm font-medium text-gray-700 mb-1">Jenis Kelamin</Label>
                    <select name="jenis_kelamin" class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500" required>
                        <option value="">Pilih...</option>
                        <option value="Laki-Laki"{{ old('jenis_kelamin') =='Laki-Laki' ? 'select' ; ''  }}>Laki -Laki</option>
                        <option value="Perempuan"{{ old('jenis_kelamin') =='Perempuan' ? 'select' ; '' }}>Perempuan</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" class="w-full border border-gray-300 rounded px-3 py-2  text-sm focus:ring-blue-500 focus:broder border-blue-500" required>
                </div>
                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nomor Telepon</label>
                    <input type="text" name="telepon" value="{{ old('') }}" class="w-full border-gray-300 rounded px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500" required>
                </div>
                <button type="submit" class="w-full bg-blue-600 text-white font-semibold py-2 rounded hover:bg-blue-700 text-sm transition">
                    Simpan & Daftar Pasien
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-grayy-500">
                    <tr>
                        <th class="px-4 py-2 text-left font-medium text-gray-500">No. Rm</th>
                        <th class="px-4 py-2 text-left font-medium text-gray-500">Nama Pasien</th>
                        <th class="px-4 py-2 text-left font-medium text-gray-500">NIK</th>
                        <th class="px-4 py-2 text-left font-medium text-gray-500">Laki - Laki/ Perempuan</th>
                        <th class="px-4 py-2 text-left font-medium text-gray-500">Tanggal Lahir</th>
                        <th class="px-4 py-2 text-left font-medium text-gray-500">Jenis Kelamin</th>
                        <th class="px-4 py-2 text-left font-medium text-gray-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($pasiens as $pasien )
                        <tr>
                            <td class="px-4 py-2 font-semibold text-blue-600">{{$pasien->no_rm}}</td>
                            <td class="px-4 py-2">{{$pasien->nama}}</td>
                            <td class="px-4 py-2">{{$pasien->nik}}</td>
                            <td class="px-4 py-2">{{}}$pasien->jenis_kelamin</td>
                            <td class="px-4 py-2">
                                <span class="px-2 py-1 text-xs rounded {{$pasien->jenis_kelamin == 'BPJS' ? 'bg-blue-100 text-blue-800'}}">
                                    {{ $pasien->Jenis_pasien }}
                                </span>
                            </td>
                            <td class="px-4 py-2 text-center">
                                <a href="#" class="text-blue-600 hover:text-indigo-900 text-xs font-semibold">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-2 text-center text-gray-500">Belum ada data pasien data pasien ditemukan</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            {{ $pasien->withQueryString()-> }}
        </div>
    </div>
</div>
@endsection