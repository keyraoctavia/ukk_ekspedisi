@extends('layouts.app')
@section('judul', 'Struk Paket')

@section('konten')
@php $rp = fn ($n) => 'Rp'.number_format((int) $n, 0, ',', '.'); @endphp

<div class="mx-auto max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="border-b border-dashed pb-4 text-center">
        <img src="{{ asset('logo.svg') }}" alt="" class="mx-auto mb-2 size-12">
        <p class="text-lg font-semibold">Priangan Kilat Express</p>
        <p class="text-xs text-slate-500">Struk penerimaan paket</p>
        <p class="mt-3 text-xl font-bold tracking-wide">{{ $paket->no_resi }}</p>
        <p class="text-xs text-slate-500">{{ $paket->tanggal_masuk->format('d M Y') }}</p>
    </div>

    <dl class="space-y-2 py-4 text-sm">
        <div class="flex justify-between"><dt class="text-slate-500">Pengirim</dt><dd>{{ $paket->pengirim?->nama }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">Penerima</dt><dd>{{ $paket->penerima_nama }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">Kota tujuan</dt><dd>{{ $paket->kota_tujuan }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">Zona</dt><dd>Zona {{ $paket->zona }}{{ $paket->zona_manual ? ' (manual)' : '' }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">Layanan</dt><dd>{{ $paket->layanan->value === 'express' ? 'Express' : 'Reguler' }}</dd></div>
        @if ($paket->berat_volumetrik !== null)
            <div class="flex justify-between"><dt class="text-slate-500">Berat aktual</dt><dd>{{ $paket->berat_aktual }} kg</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Dimensi (P×L×T)</dt><dd>{{ rtrim(rtrim($paket->panjang, '0'), '.') }} × {{ rtrim(rtrim($paket->lebar, '0'), '.') }} × {{ rtrim(rtrim($paket->tinggi, '0'), '.') }} cm</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Berat volumetrik</dt><dd>{{ $paket->berat_volumetrik }} kg</dd></div>
        @endif
        <div class="flex justify-between"><dt class="text-slate-500">Berat ditagih</dt><dd>{{ $paket->berat_tagih }} kg</dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">Tarif per kg</dt><dd class="tabular-nums">{{ $rp($paket->tarif_per_kg_saat_input) }}</dd></div>
    </dl>

    <dl class="space-y-2 border-t border-dashed py-4 text-sm">
        <div class="flex justify-between"><dt>Ongkos kirim</dt><dd class="tabular-nums">{{ $rp($paket->ongkir) }}</dd></div>
        <div class="flex justify-between"><dt>Biaya COD</dt><dd class="tabular-nums">{{ $rp($paket->biaya_cod) }}</dd></div>
        @if ($paket->asuransi)
            <div class="flex justify-between"><dt>Asuransi (0,5% dari {{ $rp($paket->nilai_barang) }})</dt><dd class="tabular-nums">{{ $rp($paket->biaya_asuransi) }}</dd></div>
        @endif
        <div class="flex justify-between border-t pt-2 text-base font-semibold"><dt>Total dibayar di loket</dt><dd class="tabular-nums">{{ $rp($paket->totalBayarLoket()) }}</dd></div>
        @if ($paket->cod)
            <p class="pt-2 text-xs text-slate-500">Nilai COD yang ditagih kurir dari penerima: {{ $rp($paket->nilai_cod) }}</p>
        @endif
    </dl>

    <div class="flex justify-end gap-2 print:hidden">
        <button type="button" onclick="window.print()" class="rounded-lg bg-brand-600 px-4 py-2 text-sm text-white hover:bg-brand-700">Cetak</button>
        <a href="{{ route('paket.show', $paket) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Detail</a>
        <a href="{{ route('paket.create') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Input lagi</a>
    </div>
</div>
@endsection