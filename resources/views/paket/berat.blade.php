@extends('layouts.app')
@section('judul', 'Lengkapi Berat')

@section('konten')
<div class="max-w-md rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <p class="mb-4 text-sm text-slate-600">
        Paket <span class="font-medium">{{ $paket->no_resi }}</span> belum punya data berat.
        Ongkir dihitung dengan tarif saat paket dicatat.
    </p>
    <form method="POST" action="{{ route('paket.berat.simpan', $paket) }}" class="space-y-3">
        @csrf @method('PUT')
        <div>
            <label for="berat_aktual" class="mb-1 block text-xs text-slate-500">Berat (kg)</label>
            <input id="berat_aktual" name="berat_aktual" type="text" inputmode="decimal"
                   value="{{ old('berat_aktual') }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @error('berat_aktual')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-2">
            <x-button type="submit">Simpan</x-button>
            <a href="{{ route('paket.show', $paket) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Batal</a>
        </div>
    </form>
</div>
@endsection