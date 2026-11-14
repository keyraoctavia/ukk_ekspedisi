@extends('layouts.app')
@section('judul', 'Data Pelanggan')

@section('konten')
@php $admin = auth()->user()->peran === \App\Enums\Peran::Admin; @endphp

<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <form method="GET" class="flex items-end gap-2">
        <div>
            <label for="q" class="mb-1 block text-xs text-slate-500">Cari nama / telepon</label>
            <input id="q" name="q" value="{{ request('q') }}" placeholder="Ketik untuk mencari..."
                   class="w-64 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500">
        </div>
        <x-button type="submit" variant="secondary">Cari</x-button>
    </form>

    @if ($admin)
        <a href="{{ route('pelanggan.create') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">
            + Tambah Pelanggan
        </a>
    @endif
</div>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr>
                <th class="px-4 py-3 text-left">Nama</th>
                <th class="px-4 py-3 text-left">Telepon</th>
                @if ($admin)<th class="px-4 py-3 text-right">Aksi</th>@endif
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($daftar as $p)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3">{{ $p->nama }}</td>
                    <td class="px-4 py-3 tabular-nums">{{ $p->telepon }}</td>
                    @if ($admin)
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('pelanggan.edit', $p) }}"
                               class="rounded-lg border border-slate-300 px-3 py-1 text-xs hover:bg-slate-50">Ubah</a>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $admin ? 3 : 2 }}" class="px-4 py-8 text-center text-slate-500">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4 flex items-center justify-between text-sm text-slate-500">
    <span>Menampilkan {{ $daftar->firstItem() ?? 0 }}-{{ $daftar->lastItem() ?? 0 }} dari {{ $daftar->total() }} data</span>
    {{ $daftar->links() }}
</div>

@unless ($admin)
    <p class="mt-4 text-xs text-slate-500">Data pelanggan hanya dapat ditambah dan diubah oleh Admin.</p>
@endunless
@endsection