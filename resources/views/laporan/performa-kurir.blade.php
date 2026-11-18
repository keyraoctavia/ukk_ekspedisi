@extends('layouts.app')
@section('judul', 'Performa Kurir')

@section('konten')
@php
    $totalTerkirim = $performa->sum('terkirim');
    $totalGagal    = $performa->sum('gagal');
    $totalAntar    = $totalTerkirim + $totalGagal;
    $persen        = fn ($n, $d) => $d > 0 ? number_format($n / $d * 100, 1, ',', '.').'%' : '-';
    $grafik = [
        'jenis' => 'bar', 'judul' => 'Persentase paket terkirim per kurir (%)',
        'label' => $performa->pluck('kode')->all(),
        'data'  => $performa->map(fn ($k) => $k['persen_terkirim'] ?? 0)->all(),
    ];
@endphp

<div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    <a href="{{ route('laporan.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 hover:bg-slate-50">Pengiriman dan Pendapatan</a>
    <a href="{{ route('laporan.rekap-cod') }}" class="rounded-lg border border-slate-300 px-4 py-2 hover:bg-slate-50">Rekap COD</a>
    <span class="rounded-lg bg-brand-600 px-4 py-2 font-medium text-white">Performa Kurir</span>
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

<p class="mb-3 text-sm text-slate-500">Dihitung per percobaan antar yang dicatat kurir pada periode (Terkirim atau Gagal Kirim). Persentase = jumlah terkirim atau gagal dibagi total percobaan.</p>

<div class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="h-64"><canvas data-grafik='@json($grafik)'></canvas></div>
</div>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr>
                <th class="px-4 py-3 text-left">Kurir</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-right">Terkirim</th>
                <th class="px-4 py-3 text-right">Gagal</th>
                <th class="px-4 py-3 text-right">Total percobaan</th>
                <th class="px-4 py-3 text-right">% Terkirim</th>
                <th class="px-4 py-3 text-right">% Gagal</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($performa as $k)
                <tr>
                    <td class="px-4 py-3">{{ $k['kode'] }} · {{ $k['nama'] }}</td>
                    <td class="px-4 py-3">{{ $k['aktif'] ? 'Aktif' : 'Nonaktif' }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $k['terkirim'] }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $k['gagal'] }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $k['total'] }}</td>
                    <td class="px-4 py-3 text-right font-medium tabular-nums">{{ $k['persen_terkirim'] !== null ? number_format($k['persen_terkirim'], 1, ',', '.').'%' : '-' }}</td>
                    <td class="px-4 py-3 text-right tabular-nums {{ ($k['persen_gagal'] ?? 0) > 0 ? 'text-red-700' : '' }}">{{ $k['persen_gagal'] !== null ? number_format($k['persen_gagal'], 1, ',', '.').'%' : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada kurir.</td></tr>
            @endforelse
            @if ($performa->isNotEmpty())
                <tr class="bg-slate-50 font-semibold">
                    <td class="px-4 py-3" colspan="2">Total</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $totalTerkirim }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $totalGagal }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $totalAntar }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $persen($totalTerkirim, $totalAntar) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $persen($totalGagal, $totalAntar) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
</div>
@endsection
