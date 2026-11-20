@extends('layouts.app')
@section('judul', 'Detail Paket')

@section('konten')
    @php
        $rp = fn ($n) => $n === null ? '-' : 'Rp' . number_format($n, 0, ',', '.');
        $s = $paket->status;
    @endphp

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">

            {{-- Informasi paket --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold">{{ $paket->no_resi }}</h2>
                        <p class="text-sm text-slate-500">Masuk {{ $paket->tanggal_masuk->format('d M Y') }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        {{-- O4: penanda tertahan di Transit --}}
                        @if ($paket->sedangTertahan())
                            <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800">Tertahan {{ $paket->lamaTransitHari() }} hari</span>
                        @endif
                        <x-badge-gagal :jumlah="$paket->jumlah_gagal_kirim" />
                        <x-badge-status :status="$paket->status" />
                    </div>
                </div>

                @if ($paket->perlu_verifikasi)
                    <div class="mb-4 flex items-center justify-between gap-3 rounded-lg bg-orange-50 px-4 py-3 text-sm text-orange-900">
                        <span>Berat paket ini kosong, jadi ongkir belum dihitung.</span>
                        <a href="{{ route('paket.berat', $paket) }}" class="rounded-lg bg-orange-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-orange-700">Verifikasi paket</a>
                    </div>
                @endif

                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-slate-500">Pengirim</dt>
                        <dd>{{ $paket->pengirim?->nama }} ({{ $paket->pengirim?->telepon }})</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Penerima</dt>
                        <dd>{{ $paket->penerima_nama }} ({{ $paket->penerima_telepon }})</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-slate-500">Alamat</dt>
                        <dd>{{ $paket->penerima_alamat }}, {{ $paket->kota_tujuan }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Zona</dt>
                        <dd>
                            Zona {{ $paket->zona }}
                            @if ($paket->zona_manual)
                                <span class="rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">manual</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Layanan</dt>
                        <dd>{{ $paket->layanan->value === 'express' ? 'Express' : 'Reguler' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Berat</dt>
                        <dd>
                            {{ $paket->berat_aktual ?? '-' }} kg (ditagih {{ $paket->berat_tagih ?? '-' }} kg)
                            @if ($paket->perlu_verifikasi)
                            <a href="{{ route('paket.berat', $paket) }}" class="ml-1 text-xs text-brand-600 underline">Verifikasi paket</a>
                            @endif
                            @if ($paket->berat_volumetrik !== null)
                                <span class="block text-xs text-slate-400">volumetrik {{ $paket->berat_volumetrik }} kg · dimensi {{ rtrim(rtrim($paket->panjang, '0'), '.') }} × {{ rtrim(rtrim($paket->lebar, '0'), '.') }} × {{ rtrim(rtrim($paket->tinggi, '0'), '.') }} cm</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Kurir</dt>
                        <dd>{{ $paket->kurir ? $paket->kurir->kode . ' - ' . $paket->kurir->user?->nama : '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Ongkir</dt>
                        <dd>
                            {{ $rp($paket->ongkir) }}
                            <span class="text-xs text-slate-400">(tarif {{ $rp($paket->tarif_per_kg_saat_input) }}/kg saat input)</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">COD</dt>
                        <dd>
                            {{ $paket->cod ? $rp($paket->nilai_cod) . ' (biaya ' . $rp($paket->biaya_cod) . ')' : 'Bukan COD' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Asuransi</dt>
                        <dd>
                            {{ $paket->asuransi ? $rp($paket->nilai_barang) . ' (biaya ' . $rp($paket->biaya_asuransi) . ')' : 'Tanpa asuransi' }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-5 flex gap-2">
                    <a href="{{ route('paket.struk', $paket) }}"
                       class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Lihat Struk</a>
                    <a href="{{ route('paket.index') }}"
                       class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Kembali</a>
                </div>
            </div>

            {{-- Aksi --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 font-semibold">Aksi</h2>

                @if ($s === \App\Enums\StatusPaket::Diterima)
                    <form method="POST" action="{{ route('paket.transit', $paket) }}" class="flex flex-wrap items-end gap-2">
                        @csrf
                        <div class="grow">
                            <label for="catatan" class="mb-1 block text-xs text-slate-500">Catatan (boleh kosong)</label>
                            <input id="catatan" name="catatan"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <x-button type="submit">Ubah ke Transit</x-button>
                    </form>

                @elseif ($s === \App\Enums\StatusPaket::Transit)
                    <a href="{{ route('penugasan.create', $paket) }}"
                       class="inline-flex items-center rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">
                        Tugaskan ke Kurir
                    </a>

                @elseif ($s === \App\Enums\StatusPaket::GagalKirim && $paket->bolehKirimUlang())
                    <p class="mb-3 text-sm text-slate-600">
                        Gagal kirim {{ $paket->jumlah_gagal_kirim }} kali. Paket boleh dikirim ulang.
                    </p>
                    <a href="{{ route('penugasan.create', $paket) }}"
                       class="inline-flex items-center rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">
                        Kirim Ulang (Tugaskan Ulang)
                    </a>

                @elseif ($paket->bolehRetur())
                    <p class="mb-3 text-sm text-slate-600">
                        Sudah gagal 2 kali. Kirim ulang tidak diizinkan, status berikutnya hanya Retur.
                    </p>
                    <form method="POST" action="{{ route('paket.retur', $paket) }}"
                          class="flex flex-wrap items-end gap-2"
                          onsubmit="return confirm('Ubah status ke Retur? Tindakan ini tidak dapat dibatalkan.')">
                        @csrf
                        <div class="grow">
                            <label for="catatan_retur" class="mb-1 block text-xs text-slate-500">Catatan (boleh kosong)</label>
                            <input id="catatan_retur" name="catatan"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <x-button type="submit" variant="danger">Ubah ke Retur</x-button>
                    </form>

                @elseif ($s === \App\Enums\StatusPaket::Dikirim)
                    <p class="text-sm text-slate-600">
                        Sedang dibawa kurir. Hasil pengantaran dilaporkan oleh kurir lewat aplikasi.
                    </p>

                @else
                    <p class="text-sm text-slate-600">Status final. Tidak ada aksi lanjutan.</p>
                @endif
            </div>
        </div>

        {{-- Riwayat status --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-semibold">Riwayat status</h2>
            <ol class="space-y-4 border-l border-slate-200 pl-4">
                @foreach ($paket->riwayat as $r)
                    <li>
                        <p class="text-sm font-medium">
                            {{ $r->status_lama ? $r->status_lama->label() . ' → ' : '' }}{{ $r->status_baru->label() }}
                        </p>
                        <p class="text-xs text-slate-500">
                            {{ $r->waktu->format('d M Y H:i') }}
                            · {{ $r->pelaku ? $r->pelaku->nama . ' (' . ucfirst($r->pelaku_peran) . ')' : 'Sistem' }}
                        </p>
                        @if ($r->catatan)
                            <p class="mt-1 text-sm text-slate-600">{{ $r->catatan }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
@endsection