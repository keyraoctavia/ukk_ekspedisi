@extends('layouts.app')
@section('judul','Tugaskan Paket ke Kurir')

@section('konten')
<div class="max-w-2xl space-y-6">
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <div>
                <p class="font-semibold">{{ $paket->no_resi }}</p>
                <p class="text-sm text-slate-500">{{ $paket->penerima_nama }} · {{ $paket->kota_tujuan }}</p>
            </div>
            <div class="flex items-center gap-2">
                <x-badge-gagal :jumlah="$paket->jumlah_gagal_kirim" />
                <x-badge-status :status="$paket->status" />
            </div>
        </div>
        @if ($paket->status->value === 'gagal_kirim')
            <p class="mt-3 text-sm text-slate-600">
                Pernah gagal kirim {{ $paket->jumlah_gagal_kirim }} kali. Boleh ditugaskan ke kurir yang sama atau kurir lain.
                @if ((int) $paket->jumlah_gagal_kirim === 1) Bila gagal sekali lagi, paket harus diretur. @endif
            </p>
        @endif
    </div>

    @if ($paket->bolehRetur() || ! in_array($paket->status->value, ['transit', 'gagal_kirim']))
        <div class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Paket ini tidak dapat ditugaskan ({{ $paket->status->label() }}, gagal {{ $paket->jumlah_gagal_kirim }}x).
            <a class="underline" href="{{ route('paket.show', $paket) }}">Kembali ke detail</a>
        </div>
    @else
        <form method="POST" action="{{ route('penugasan.store', $paket) }}" x-data="{ kirim: false }" @submit="kirim = true"
              class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <h2 class="mb-3 font-semibold">Pilih kurir aktif</h2>

            {{-- Filter kurir menurut zona paket yang sedang dibawa --}}
            @php
                $chip = fn ($aktif) => $aktif
                    ? 'border-brand-600 bg-brand-600 text-white'
                    : 'border-slate-300 bg-white text-slate-700 hover:bg-brand-50';
            @endphp
            <div class="mb-3 flex flex-wrap items-center gap-2 text-sm">
                <span class="text-slate-500">Filter zona:</span>
                <a href="{{ route('penugasan.create', $paket) }}" class="rounded-full border px-3 py-1 {{ $chip(! $zona) }}">Semua</a>
                @foreach ([1, 2, 3] as $z)
                    <a href="{{ route('penugasan.create', ['paket' => $paket, 'zona' => $z]) }}"
                       class="rounded-full border px-3 py-1 {{ $chip($zona === $z) }}">Zona {{ $z }}{{ (int) $paket->zona === $z ? ' (zona paket ini)' : '' }}</a>
                @endforeach
            </div>
            @if ($zona)
                <p class="mb-3 text-xs text-slate-500">Menampilkan kurir yang sedang membawa paket Zona {{ $zona }} atau belum membawa paket ({{ $kurir->count() }} dari {{ $jumlahSemua }} kurir aktif).</p>
            @endif

            <div class="space-y-2">
                @forelse ($kurir as $k)
                    @php $penuh = $k->dikirim_count >= $k->batas_paket; @endphp
                    <label class="flex items-center justify-between rounded-lg border px-4 py-3 text-sm {{ $penuh ? 'border-slate-200 bg-slate-50 text-slate-400' : 'border-slate-300 hover:bg-slate-50' }}">
                        <span class="flex items-center gap-3">
                            <input type="radio" name="kurir_id" value="{{ $k->id }}" @disabled($penuh) @checked(old('kurir_id') == $k->id)>
                            <span>
                                <span class="font-medium">{{ $k->kode }}</span> · {{ $k->user?->nama }}
                                <span class="block text-xs text-slate-400">{{ empty($k->zona_dibawa) ? 'Belum membawa paket' : 'Membawa: Zona '.implode(', ', $k->zona_dibawa) }}</span>
                            </span>
                        </span>
                        <span class="tabular-nums">{{ $k->dikirim_count }}/{{ $k->batas_paket }} paket{{ $penuh ? ' (penuh)' : '' }}</span>
                    </label>
                @empty
                    <p class="text-sm text-slate-500">{{ $zona ? "Tidak ada kurir yang cocok untuk Zona {$zona}. Coba filter Semua." : 'Belum ada kurir aktif.' }}</p>
                @endforelse
            </div>
            @error('kurir_id')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror

            <div class="mt-4">
                <label for="catatan" class="mb-1 block text-sm font-medium">Catatan (boleh kosong)</label>
                <input id="catatan" name="catatan" value="{{ old('catatan') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <a href="{{ route('paket.show', $paket) }}" class="inline-flex items-center rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Batal</a>
                <x-button type="submit" x-bind:disabled="kirim">Tugaskan</x-button>
            </div>
        </form>
    @endif
</div>
@endsection