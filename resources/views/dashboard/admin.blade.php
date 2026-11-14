@extends('layouts.app')
@section('judul', 'Dashboard')

@section('konten')
<div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs text-slate-500">Paket masuk hari ini</p>
        <p class="text-3xl font-semibold">{{ $masukHariIni }}</p>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs text-slate-500">Perlu tindak lanjut (Gagal Kirim)</p>
        <p class="text-3xl font-semibold">{{ $gagalKirim }}</p>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs text-slate-500">Menunggu penugasan (Transit)</p>
        <p class="text-3xl font-semibold">{{ $transit }}</p>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs text-slate-500">Sedang dikirim (Dikirim)</p>
        <p class="text-3xl font-semibold">{{ $dikirim }}</p>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs text-slate-500">COD belum disetor</p>
        <p class="text-3xl font-semibold">Rp{{ number_format($codBelumDisetor, 0, ',', '.') }}</p>
    </div>
</div>
@endsection