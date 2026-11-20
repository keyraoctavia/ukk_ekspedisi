@extends('layouts.app')
@section('judul', 'Data Paket')

@section('konten')
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <form method="GET" class="flex flex-wrap items-end gap-2">
        <div>
            <label for="q" class="mb-1 block text-xs text-slate-500">Cari resi / penerima</label>
            <input id="q" name="q" value="{{ request('q') }}" placeholder="Ketik untuk mencari..."
                   class="w-56 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="status" class="mb-1 block text-xs text-slate-500">Status</label>
            <select id="status" name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua status</option>
                @foreach (\App\Enums\StatusPaket::cases() as $s)
                    <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex items-center gap-2 pb-2 text-sm">
            <input type="checkbox" name="tertahan" value="1" @checked(request()->boolean('tertahan')) class="rounded border-slate-300">
            Tertahan di Transit &gt; 3 hari
        </label>
        <x-button type="submit" variant="secondary">Cari</x-button>
    </form>

    <a href="{{ route('paket.create') }}"
       class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">+ Input Paket</a>
</div>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr>
                <th class="px-4 py-3 text-left">Resi</th>
                <th class="px-4 py-3 text-left">Tanggal masuk</th>
                <th class="px-4 py-3 text-left">Pengirim</th>
                <th class="px-4 py-3 text-left">Penerima</th>
                <th class="px-4 py-3 text-left">Kota</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-right">Ongkir</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($daftar as $p)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-medium">
                        {{ $p->no_resi }}
                        @if ($p->zona_manual)<span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">zona manual</span>@endif
                        @if ($p->perlu_verifikasi)<span class="ml-1 rounded bg-orange-100 px-1.5 py-0.5 text-xs text-orange-800">perlu verifikasi</span>@endif
                    </td>
                    <td class="px-4 py-3">{{ $p->tanggal_masuk->format('d M Y') }}</td>
                    <td class="px-4 py-3">{{ $p->pengirim?->nama }}</td>
                    <td class="px-4 py-3">{{ $p->penerima_nama }}</td>
                    <td class="px-4 py-3">{{ $p->kota_tujuan }}</td>
                    <td class="px-4 py-3">
                        <x-badge-status :status="$p->status" />
                        <x-badge-gagal :jumlah="$p->jumlah_gagal_kirim" class="ml-1" />
                        @if ($p->sedangTertahan())<span class="ml-1 rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-800">Tertahan {{ $p->lamaTransitHari() }} hari</span>@endif
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $p->ongkir !== null ? 'Rp'.number_format($p->ongkir, 0, ',', '.') : '-' }}</td>
                    <td class="px-4 py-3 text-right">
                        @if ($p->perlu_verifikasi)
                            <a href="{{ route('paket.berat', $p) }}" class="mr-1 rounded-lg border border-orange-300 px-3 py-1 text-xs text-orange-800 hover:bg-orange-50">Verifikasi</a>
                        @endif
                        <a href="{{ route('paket.show', $p) }}" class="rounded-lg border border-slate-300 px-3 py-1 text-xs hover:bg-slate-50">Detail</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">Belum ada paket.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4 flex items-center justify-between text-sm text-slate-500">
    <span>Menampilkan {{ $daftar->firstItem() ?? 0 }}-{{ $daftar->lastItem() ?? 0 }} dari {{ $daftar->total() }} data</span>
    {{ $daftar->links() }}
</div>
@endsection