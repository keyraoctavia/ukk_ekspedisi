@extends('layouts.app')
@section('judul', 'Dashboard')

@section('konten')
@php $rp = fn ($n) => 'Rp'.number_format((int) $n, 0, ',', '.'); @endphp
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
    <x-stat-card label="Paket masuk hari ini" :nilai="$masukHariIni" />
    <x-stat-card label="Perlu tindak lanjut" :nilai="$gagalKirim" keterangan="Status Gagal Kirim" />
    <x-stat-card label="Menunggu penugasan" :nilai="$transit" keterangan="Status Transit" />
    <x-stat-card label="Sedang dikirim" :nilai="$dikirim" />
    <x-stat-card label="COD belum disetor" :nilai="$rp($codBelum)" />
</div>

<div class="mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="h-64"><canvas data-grafik='@json($grafikHarian)'></canvas></div>
</div>
@endsection