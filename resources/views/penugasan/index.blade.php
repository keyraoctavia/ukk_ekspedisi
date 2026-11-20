@extends('layouts.app')
@section('judul', 'Penugasan Kurir')

@section('konten')
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">Resi</th>
                    <th class="px-4 py-3 text-left">Tujuan</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Gagal</th>
                    <th class="px-4 py-3 text-left">Kurir sebelumnya</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($daftar as $p)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium">{{ $p->no_resi }}</td>
                        <td class="px-4 py-3">{{ $p->penerima_nama }} · {{ $p->kota_tujuan }}</td>
                        <td class="px-4 py-3">
                            <x-badge-status :status="$p->status" />
                        </td>
                        <td class="px-4 py-3">
                            @if ($p->jumlah_gagal_kirim > 0)
                                <x-badge-gagal :jumlah="$p->jumlah_gagal_kirim" />
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $p->kurir ? $p->kurir->kode : '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            @if ($p->bolehRetur())
                                <a href="{{ route('paket.show', $p) }}"
                                   class="rounded-lg border border-red-300 px-3 py-1 text-xs text-red-700 hover:bg-red-50">
                                    Perlu Retur
                                </a>
                            @else
                                <a href="{{ route('penugasan.create', $p) }}"
                                   class="rounded-lg bg-brand-600 px-3 py-1 text-xs text-white hover:bg-brand-700">
                                    {{ $p->status->value === 'gagal_kirim' ? 'Kirim Ulang' : 'Tugaskan' }}
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                            Tidak ada paket yang menunggu penugasan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex items-center justify-between text-sm text-slate-500">
        <span>
            Menampilkan {{ $daftar->firstItem() ?? 0 }}-{{ $daftar->lastItem() ?? 0 }} dari {{ $daftar->total() }} data
        </span>
        {{ $daftar->links() }}
    </div>
@endsection