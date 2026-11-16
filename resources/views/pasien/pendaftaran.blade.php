@extends('layout.app')

@section('content')
    <div class="container mx-auto px-4 py-8">
        <div class="rounded-lg bg-white p-6 shadow">
            <h1 class="text-2xl font-bold text-gray-800">Dashboard Pasien</h1>
            <p class="mt-2 text-gray-600">
                Selamat datang, {{ auth()->user()->nama_lengkap }}. Anda berhasil masuk.
            </p>

            <form action="{{ route('logout') }}" method="POST" class="mt-6">
                @csrf
                <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
                    Keluar
                </button>
            </form>
        </div>
    </div>
@endsection
