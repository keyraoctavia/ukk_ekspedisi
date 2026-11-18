@extends('layouts.app')
@section('judul', 'Laporan')

@section('konten')
@php
    $rp = fn ($n) => 'Rp'.number_format((int) $n, 0, ',', '.');
    $totalPaket = array_sum($pengiriman);
    $grafikStatus = [
        'jenis' => 'doughnut', 'judul' => 'Status paket',
        'label' => array_map(fn ($s) => $s->label(), \App\Enums\StatusPaket::cases()),
        'data' => array_values($pengiriman),
        'kunciStatus' => array_map(fn ($s) => $s->value, \App\Enums\StatusPaket::cases()),
    ];
    $grafikZona = [
        'jenis' => 'bar', 'judul' => 'Pendapatan per zona (Rp)',
        'label' => $pendapatan->map(fn ($z) => 'Zona '.$z['zona'])->all(),
        'data' => $pendapatan->map(fn ($z) => $z['total'])->all(),
    ];
@endphp

<div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    <span class="rounded-lg bg-brand-600 px-4 py-2 font-medium text-white">Pengiriman dan Pendapatan</span>
    <a href="{{ route('laporan.rekap-cod') }}" class="rounded-lg border border-slate-300 px-4 py-2 hover:bg-slate-50">Rekap COD</a>
    <a href="{{ route('laporan.performa-kurir') }}" class="rounded-lg border border-slate-300 px-4 py-2 hover:bg-slate-50">Performa Kurir</a>
</div>

<form method="GET" class="mb-6 flex flex-wrap items-end gap-2">
    <div>
        <label for="tanggal_mulai" class="mb-1 block text-xs text-slate-500">Dari tanggal</label>
        <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ $mulai->toDateString() }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label for="tanggal_akhir" class="mb-1 block text-xs text-slate-500">Sampai tanggal</label>
        <input id="tanggal_akhir" name="tanggal_akhir" type="date" value="{{ $akhir->toDateString() }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <x-button type="submit">Tampilkan</x-button>
</form>
@error('tanggal_akhir')<p class="mb-4 text-sm text-red-600">{{ $message }}</p>@enderror

<h2 class="mb-2 font-semibold">Laporan pengiriman <span class="text-sm font-normal text-slate-500">(menurut tanggal masuk, status saat ini)</span></h2>
<div class="mb-6 grid gap-3 sm:grid-cols-3 lg:grid-cols-7">
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs text-slate-500">Total masuk</p><p class="text-2xl font-semibold tabular-nums">{{ $totalPaket }}</p>
    </div>
    @foreach (\App\Enums\StatusPaket::cases() as $s)
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-slate-500">{{ $s->label() }}</p><p class="text-2xl font-semibold tabular-nums">{{ $pengiriman[$s->value] }}</p>
        </div>
    @endforeach
</div>

<div class="mb-6 grid gap-6 lg:grid-cols-2">
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="h-64"><canvas data-grafik='@json($grafikStatus)'></canvas></div>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="h-64"><canvas data-grafik='@json($grafikZona)'></canvas></div>
    </div>
</div>

<h2 class="mb-2 font-semibold">Pendapatan per zona <span class="text-sm font-normal text-slate-500">(ongkir + biaya COD + asuransi, semua paket yang masuk pada periode)</span></h2>
<div class="mb-6 overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr><th class="px-4 py-3 text-left">Zona</th><th class="px-4 py-3 text-right">Paket</th><th class="px-4 py-3 text-right">Ongkir</th><th class="px-4 py-3 text-right">Biaya COD</th><th class="px-4 py-3 text-right">Asuransi</th><th class="px-4 py-3 text-right">Pendapatan</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($pendapatan as $z)
                <tr>
                    <td class="px-4 py-3">Zona {{ $z['zona'] }} · {{ $z['nama'] }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $z['jumlah'] }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $rp($z['ongkir']) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $rp($z['biaya_cod']) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $rp($z['biaya_asuransi']) }}</td>
                    <td class="px-4 py-3 text-right font-medium tabular-nums">{{ $rp($z['total']) }}</td>
                </tr>
            @endforeach
            <tr class="bg-slate-50 font-semibold">
                <td class="px-4 py-3">Total</td>
                <td class="px-4 py-3 text-right tabular-nums">{{ $pendapatan->sum('jumlah') }}</td>
                <td class="px-4 py-3 text-right tabular-nums">{{ $rp($pendapatan->sum('ongkir')) }}</td>
                <td class="px-4 py-3 text-right tabular-nums">{{ $rp($pendapatan->sum('biaya_cod')) }}</td>
                <td class="px-4 py-3 text-right tabular-nums">{{ $rp($pendapatan->sum('biaya_asuransi')) }}</td>
                <td class="px-4 py-3 text-right tabular-nums">{{ $rp($pendapatan->sum('total')) }}</td>
            </tr>
        </tbody>
    </table>
</div>

<h2 class="mb-2 font-semibold">Paket pernah gagal kirim</h2>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr><th class="px-4 py-3 text-left">Resi</th><th class="px-4 py-3 text-left">Kota</th><th class="px-4 py-3 text-left">Gagal</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-left">Kurir</th><th class="px-4 py-3 text-left">Catatan terakhir</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($gagal as $g)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $g['no_resi'] }}</td><td class="px-4 py-3">{{ $g['kota'] }}</td>
                    <td class="px-4 py-3">{{ $g['jumlah_gagal'] }}x</td><td class="px-4 py-3">{{ $g['status'] }}</td>
                    <td class="px-4 py-3">{{ $g['kurir'] }}</td><td class="px-4 py-3">{{ $g['catatan'] ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Tidak ada paket gagal kirim pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection