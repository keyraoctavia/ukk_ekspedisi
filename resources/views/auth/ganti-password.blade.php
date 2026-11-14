@extends('layouts.app')
@section('judul', 'Ganti Password')

@section('konten')
<div class="max-w-lg rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <form method="POST" action="{{ route('password.update') }}" x-data="{ kirim: false }" @submit="kirim = true" class="space-y-4">
        @csrf
        @method('PUT')
        @foreach ([
            'password_lama' => 'Password lama',
            'password_baru' => 'Password baru',
            'password_baru_confirmation' => 'Konfirmasi password baru',
        ] as $nama => $label)
            <div>
                <label for="{{ $nama }}" class="mb-1 block text-sm font-medium">{{ $label }} <span class="text-red-600">*</span></label>
                <input id="{{ $nama }}" name="{{ $nama }}" type="password"
                       class="w-full rounded-lg border {{ $errors->has($nama) ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500">
                @error($nama)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <div class="flex justify-end">
            <x-button type="submit" x-bind:disabled="kirim">Simpan</x-button>
        </div>
    </form>
</div>
@endsection