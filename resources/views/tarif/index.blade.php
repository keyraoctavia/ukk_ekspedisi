@extends('layouts.app')
@section('judul', 'Tarif per Kilogram')

@section('konten')
@php $manajer = auth()->user()->peran === \App\Enums\Peran::Manajer; @endphp

<div class="max-w-2xl overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr>
                <th class="px-4 py-3 text-left">Zona</th>
                <th class="px-4 py-3 text-left">Wilayah</th>
                <th class="px-4 py-3 text-right">Tarif per kg</th>
                <th class="px-4 py-3 text-left">Terakhir diubah</th>
                @if ($manajer)<th class="px-4 py-3 text-right">Ubah</th>@endif
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($tarif as $t)
                <tr>
                    <td class="px-4 py-3 font-medium">Zona {{ $t->zona }}</td>
                    <td class="px-4 py-3">{{ $t->nama_zona }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">Rp{{ number_format($t->tarif_per_kg, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ $t->updated_at?->format('d M Y H:i') ?? '-' }}</td>
                    @if ($manajer)
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('tarif.update', $t) }}" class="flex justify-end gap-2">
                                @csrf @method('PUT')
                                <input name="tarif_per_kg" type="number" min="1" value="{{ old('tarif_per_kg') && old('_zona') == $t->zona ? old('tarif_per_kg') : $t->tarif_per_kg }}"
                                       class="w-28 rounded-lg border border-slate-300 px-2 py-1 text-right text-sm">
                                <button class="rounded-lg bg-brand-600 px-3 py-1 text-xs text-white hover:bg-brand-700">Simpan</button>
                            </form>
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@error('tarif_per_kg')<p class="mt-3 text-sm text-red-600">{{ $message }}</p>@enderror

<p class="mt-4 max-w-2xl text-xs text-slate-500">
    Perubahan tarif hanya berlaku untuk paket yang dibuat sesudahnya. Ongkir paket lama dan laporan pendapatan tidak berubah.
    @unless ($manajer) Tarif hanya dapat diubah oleh Manajer. @endunless
</p>

<h2 class="mb-2 mt-8 font-semibold">Riwayat perubahan tarif</h2>
<div class="max-w-2xl overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr>
                <th class="px-4 py-3 text-left">Waktu</th>
                <th class="px-4 py-3 text-left">Zona</th>
                <th class="px-4 py-3 text-right">Tarif lama</th>
                <th class="px-4 py-3 text-right">Tarif baru</th>
                <th class="px-4 py-3 text-left">Diubah oleh</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($riwayat as $r)
                <tr>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ $r->waktu->format('d M Y H:i') }}</td>
                    <td class="px-4 py-3">Zona {{ $r->zona }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">Rp{{ number_format($r->tarif_lama, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">Rp{{ number_format($r->tarif_baru, 0, ',', '.') }}</td>
                    <td class="px-4 py-3">{{ $r->pengubah?->nama ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-3 text-center text-slate-400">Belum ada perubahan tarif.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection