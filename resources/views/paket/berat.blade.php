@extends('layouts.app')
@section('judul', 'Verifikasi Paket')

@section('konten')
@php $rp = fn ($n) => 'Rp'.number_format((int) $n, 0, ',', '.'); @endphp
<div class="max-w-xl space-y-4">
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-3 flex items-center justify-between">
            <div>
                <p class="font-semibold">{{ $paket->no_resi }}</p>
                <p class="text-sm text-slate-500">{{ $paket->penerima_nama }} · {{ $paket->kota_tujuan }}</p>
            </div>
            <span class="rounded bg-orange-100 px-2 py-0.5 text-xs text-orange-800">perlu verifikasi</span>
        </div>
        <dl class="grid gap-2 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-slate-500">Zona tersimpan</dt>
                <dd>Zona {{ $paket->zona }}@if ($paket->zona_manual) <span class="text-xs text-amber-700">(zona manual)</span>@endif</dd>
            </div>
            <div>
                <dt class="text-slate-500">Layanan</dt>
                <dd>{{ ucfirst($paket->layanan->value) }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Berat</dt>
                <dd>belum ada</dd>
            </div>
            <div>
                <dt class="text-slate-500">Ongkir</dt>
                <dd>belum dihitung</dd>
            </div>
        </dl>
    </div>

    <form method="POST" action="{{ route('paket.berat.simpan', $paket) }}" x-data="{ kirim: false }" @submit="kirim = true"
          class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        @csrf @method('PUT')

        <div>
            <label for="berat_aktual" class="mb-1 block text-sm font-medium">Berat (kg) <span class="text-red-600">*</span></label>
            <input id="berat_aktual" name="berat_aktual" type="text" inputmode="decimal" value="{{ old('berat_aktual') }}"
                   class="w-full rounded-lg border {{ $errors->has('berat_aktual') ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm">
            @error('berat_aktual')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="zona_manual" class="mb-1 block text-sm font-medium">Zona (dipakai hanya bila Pusat Wilayah tidak memberi zona)</label>
            <select id="zona_manual" name="zona_manual"
                    class="w-full rounded-lg border {{ $errors->has('zona_manual') ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm">
                <option value="">Pertahankan Zona {{ $paket->zona }}</option>
                @foreach ($tarif as $t)
                    <option value="{{ $t->zona }}" @selected((string) old('zona_manual') === (string) $t->zona)>
                        Zona {{ $t->zona }} · {{ $t->nama_zona }} ({{ $rp($t->tarif_per_kg) }}/kg)
                    </option>
                @endforeach
            </select>
            @error('zona_manual')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <p class="rounded-lg bg-brand-50 px-3 py-2 text-sm text-brand-700">
            Saat disimpan, sistem menghitung ulang zona dari kota tujuan lewat Pusat Wilayah, lalu menghitung berat tagih
            (dibulatkan ke atas, minimal 1 kg) dan ongkir, kemudian menghapus penanda perlu verifikasi.
        </p>

        <div class="flex justify-end gap-2">
            <a href="{{ route('paket.show', $paket) }}" class="inline-flex items-center rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Batal</a>
            <x-button type="submit" x-bind:disabled="kirim">Simpan dan hitung</x-button>
        </div>
    </form>
</div>
@endsection
