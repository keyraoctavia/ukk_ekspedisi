@extends('layouts.app')
@section('judul','Rekap COD per Kurir')
@section('konten')
@php $rp = fn ($n) => 'Rp'.number_format((int) $n, 0, ',', '.'); @endphp

<div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    <a href="{{ route('laporan.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 hover:bg-slate-50">Pengiriman dan Pendapatan</a>
    <span class="rounded-lg bg-brand-600 px-4 py-2 font-medium text-white">Rekap COD</span>
    <a href="{{ route('laporan.performa-kurir') }}" class="rounded-lg border border-slate-300 px-4 py-2 hover:bg-slate-50">Performa Kurir</a>
</div>

<p class="mb-3 text-sm text-slate-500">Semua paket COD berstatus Terkirim sampai hari ini (tidak dibatasi periode).</p>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr><th class="px-4 py-3 text-left">Kurir</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-right">Belum disetor</th><th class="px-4 py-3 text-right">Sudah disetor</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($rekap as $r)
                <tr>
                    <td class="px-4 py-3">{{ $r['kode'] }} · {{ $r['nama'] }}</td>
                    <td class="px-4 py-3">{{ $r['aktif'] ? 'Aktif' : 'Nonaktif' }}</td>
                    <td class="px-4 py-3 text-right font-medium tabular-nums {{ $r['belum'] > 0 ? 'text-amber-700' : '' }}">{{ $rp($r['belum']) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $rp($r['sudah']) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada kurir.</td></tr>
            @endforelse
            @if ($rekap->isNotEmpty())
                <tr class="bg-slate-50 font-semibold">
                    <td class="px-4 py-3" colspan="2">Total</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $rp($rekap->sum('belum')) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $rp($rekap->sum('sudah')) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
</div>
@endsection