@extends('layouts.app')
@section('judul', 'COD / Setoran')

@section('konten')
@php $rp = fn ($n) => 'Rp'.number_format((int) $n, 0, ',', '.'); @endphp

<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <form method="GET" class="flex flex-wrap items-end gap-2">
        <div>
            <label for="kurir_id" class="mb-1 block text-xs text-slate-500">Kurir</label>
            <select id="kurir_id" name="kurir_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua kurir</option>
                @foreach ($kurir as $k)
                    <option value="{{ $k->id }}" @selected(request('kurir_id') == $k->id)>{{ $k->kode }} - {{ $k->user?->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="mb-1 block text-xs text-slate-500">Status setoran</label>
            <select id="status" name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua</option>
                <option value="belum" @selected(request('status') === 'belum')>Belum disetor</option>
                <option value="sudah" @selected(request('status') === 'sudah')>Sudah disetor</option>
            </select>
        </div>
        <x-button type="submit" variant="secondary">Filter</x-button>
    </form>
    <div class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm shadow-sm">
        Belum disetor (sesuai filter): <span class="font-semibold tabular-nums">{{ $rp($totalBelum) }}</span>
    </div>
</div>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr>
                <th class="px-4 py-3 text-left">Resi</th>
                <th class="px-4 py-3 text-left">Kurir</th>
                <th class="px-4 py-3 text-right">Nilai COD</th>
                <th class="px-4 py-3 text-left">Status setoran</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($daftar as $p)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-medium">{{ $p->no_resi }}</td>
                    <td class="px-4 py-3">{{ $p->kurir?->kode }} {{ $p->kurir?->user?->nama }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $rp($p->nilai_cod) }}</td>
                    <td class="px-4 py-3">
                        @if ($p->sudahDisetor())
                            <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs text-green-800">Sudah disetor {{ $p->disetor_pada->format('d M Y H:i') }}</span>
                        @else
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs text-amber-800">Belum disetor</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        @unless ($p->sudahDisetor())
                            <form method="POST" action="{{ route('cod.setor', $p) }}" class="inline"
                                  onsubmit="return confirm('Catat setoran {{ $rp($p->nilai_cod) }} untuk {{ $p->no_resi }}?')">
                                @csrf
                                <button class="rounded-lg bg-brand-600 px-3 py-1 text-xs text-white hover:bg-brand-700">Catat Sudah Disetor</button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada paket COD Terkirim.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4 flex items-center justify-between text-sm text-slate-500">
    <span>Menampilkan {{ $daftar->firstItem() ?? 0 }}-{{ $daftar->lastItem() ?? 0 }} dari {{ $daftar->total() }} data</span>
    {{ $daftar->links() }}
</div>
@endsection