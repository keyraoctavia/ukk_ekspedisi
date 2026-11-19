@extends('layouts.guest')
@section('judul', 'Login')

@section('konten')
<div class="flex min-h-screen items-center justify-center px-4">
    <div class="w-full max-w-sm rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-5 flex flex-col items-center gap-2">
            <img src="{{ asset('logo.svg') }}" alt="Logo Priangan Kilat Express" class="size-16">
            <h1 class="text-center text-xl font-semibold text-brand-700">Priangan Kilat Express</h1>
        </div>

        <form method="POST" action="{{ route('login.proses') }}" x-data="{ kirim: false }" @submit="kirim = true" class="space-y-4">
            @csrf
            <div>
                <label for="username" class="mb-1 block text-sm font-medium">Username <span class="text-red-600">*</span></label>
                <input id="username" name="username" value="{{ old('username') }}" autofocus
                       class="w-full rounded-lg border {{ $errors->has('username') ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500">
                @error('username')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm font-medium">Password <span class="text-red-600">*</span></label>
                <input id="password" name="password" type="password"
                       class="w-full rounded-lg border {{ $errors->has('password') ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500">
                @error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <x-button type="submit" class="w-full" x-bind:disabled="kirim">Login</x-button>
        </form>

        <p class="mt-4 text-center text-sm">
            <a href="{{ url('/cek-resi') }}" class="text-brand-600 hover:underline">Cek resi paket</a>
        </p>
    </div>
</div>
@endsection