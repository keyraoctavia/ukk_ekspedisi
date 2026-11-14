@extends('layouts.app')
@section('judul', 'Dashboard')

@section('konten')
<div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs text-slate-500">Paket masuk bulan ini</p>
        <p class="text-3xl font-semibold">{{ $paketBulanIni }}</p>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs text-slate-500">Pendapatan bulan ini</p>
        <p class="text-3xl font-semibold">Rp{{ number_format($pendapatanBulanIni, 0, ',', '.') }}</p>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs text-slate-500">COD belum disetor (total)</p>
        <p class="text-3xl font-semibold">Rp{{ number_format($codBelumDisetor, 0, ',', '.') }}</p>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs text-slate-500">Paket Gagal Kirim</p>
        <p class="text-3xl font-semibold">{{ $gagalKirim }}</p>
    </div>
</div>
@endsection