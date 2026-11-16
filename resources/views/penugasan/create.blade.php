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
            <x-badge-status :status="$paket->status" />
        </div>
        @if ($paket->status->value === 'gagal_kirim')
            <p class="mt-3 text-sm text-slate-600">Gagal kirim {{ $paket->jumlah_gagal_kirim }} kali. Boleh ditugaskan ke kurir yang sama atau kurir lain.</p>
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

            <div class="space-y-2">
                @forelse ($kurir as $k)
                    @php $penuh = $k->dikirim_count >= $k->batas_paket; @endphp
                    <label class="flex items-center justify-between rounded-lg border px-4 py-3 text-sm {{ $penuh ? 'border-slate-200 bg-slate-50 text-slate-400' : 'border-slate-300 hover:bg-slate-50' }}">
                        <span class="flex items-center gap-3">
                            <input type="radio" name="kurir_id" value="{{ $k->id }}" @disabled($penuh) @checked(old('kurir_id') == $k->id)>
                            <span><span class="font-medium">{{ $k->kode }}</span> · {{ $k->user?->nama }}</span>
                        </span>
                        <span class="tabular-nums">{{ $k->dikirim_count }}/{{ $k->batas_paket }} paket{{ $penuh ? ' (penuh)' : '' }}</span>
                    </label>
                @empty
                    <p class="text-sm text-slate-500">Belum ada kurir aktif.</p>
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