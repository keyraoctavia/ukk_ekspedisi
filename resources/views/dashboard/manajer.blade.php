@extends('layouts.app')
@section('judul', 'Dashboard')

@section('konten')
@php $rp = fn ($n) => 'Rp'.number_format((int) $n, 0, ',', '.'); @endphp
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card label="Paket masuk bulan ini" :nilai="$masukBulanIni" />
    <x-stat-card label="Pendapatan bulan ini" :nilai="$rp($pendapatan)" keterangan="Ongkir + biaya COD + asuransi" />
    <x-stat-card label="COD belum disetor" :nilai="$rp($codBelum)" keterangan="Semua kurir" />
    <x-stat-card label="Paket pernah gagal kirim" :nilai="$gagalKirim" keterangan="Status saat ini: Gagal Kirim" />
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><div class="h-64"><canvas data-grafik='@json($grafikStatus)'></canvas></div></div>
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><div class="h-64"><canvas data-grafik='@json($grafikZona)'></canvas></div></div>
</div>
@endsection