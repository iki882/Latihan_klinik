@extends('layout.auth')

@section('content')
<div class="flex items-center justify-center min-h-[80vh] bg-[#edf2f7] px-4">
    <div class="bg-white p-6 sm:p-7 rounded-2xl shadow-lg w-full max-w-sm relative">
        
        <div class="mb-5">
            <div class="w-9 h-9 bg-[#0ea5e9] rounded-xl flex items-center justify-center shadow-md">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
            </div>
            <div class="border-b border-gray-100 mt-4"></div>
        </div>

        @if ($errors->any())
            <div class="mb-4 bg-red-50 border border-red-200 text-red-600 px-3 py-2 rounded-xl text-xs">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('login') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-gray-500 text-[11px] font-bold uppercase tracking-wider mb-1.5">Username</label>
                <input type="text" name="username" value="{{ old('username') }}" placeholder="Masukkan username" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white transition" required>
            </div>

            <div>
                <label class="block text-gray-500 text-[11px] font-bold uppercase tracking-wider mb-1.5">Password</label>
                <input type="password" name="password" placeholder="********" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white transition" required>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full bg-[#0ea5e9] hover:bg-[#0284c7] text-white font-medium py-2.5 px-4 rounded-xl shadow-md shadow-sky-500/20 transition duration-200 text-sm">
                    Masuk
                </button>
            </div>
        </form>

    </div>
</div>
@endsection