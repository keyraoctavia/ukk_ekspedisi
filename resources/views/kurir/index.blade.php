@extends('layouts.app')
@section('judul', 'Data Kurir')

@section('konten')
@php $admin = auth()->user()->peran === \App\Enums\Peran::Admin; @endphp

@error('password_sementara')
    <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
@enderror

<div x-data="{ modal: null, aksi: '', judul: '' }" @keydown.escape.window="modal = null">

    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex items-end gap-2">
            <div>
                <label for="q" class="mb-1 block text-xs text-slate-500">Cari kode / nama / telepon</label>
                <input id="q" name="q" value="{{ request('q') }}" placeholder="Ketik untuk mencari..."
                       class="w-64 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500">
            </div>
            <x-button type="submit" variant="secondary">Cari</x-button>
        </form>

        @if ($admin)
            <a href="{{ route('kurir.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">
                + Tambah Kurir
            </a>
        @endif
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">Kode</th>
                    <th class="px-4 py-3 text-left">Nama</th>
                    <th class="px-4 py-3 text-left">Telepon</th>
                    <th class="px-4 py-3 text-left">Muatan</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Akun login</th>
                    @if ($admin)<th class="px-4 py-3 text-right">Aksi</th>@endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($daftar as $k)
                    @php $punyaAkun = (bool) $k->user?->password_hash; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium">{{ $k->kode }}</td>
                        <td class="px-4 py-3">{{ $k->user?->nama }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $k->telepon }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $k->dikirim_count }}/{{ $k->batas_paket }}</td>
                        <td class="px-4 py-3">
                            @if ($k->aktif())
                                <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">Aktif</span>
                            @else
                                <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-medium text-slate-600">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $punyaAkun ? 'Sudah ada' : 'Belum dibuat' }}</td>
                        @if ($admin)
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap justify-end gap-1">
                                    <a href="{{ route('kurir.edit', $k) }}"
                                       class="rounded-lg border border-slate-300 px-3 py-1 text-xs hover:bg-slate-50">Ubah</a>

                                    @if ($punyaAkun)
                                        <button type="button"
                                                @click="modal = 'password'; aksi = '{{ route('kurir.reset-password', $k) }}'; judul = 'Reset password {{ $k->kode }}'"
                                                class="rounded-lg border border-slate-300 px-3 py-1 text-xs hover:bg-slate-50">Reset Password</button>
                                    @else
                                        <button type="button"
                                                @click="modal = 'password'; aksi = '{{ route('kurir.akun', $k) }}'; judul = 'Buat akun {{ $k->kode }}'"
                                                class="rounded-lg border border-slate-300 px-3 py-1 text-xs hover:bg-slate-50">Buat Akun</button>
                                    @endif

                                    @if ($k->aktif())
                                        <button type="button"
                                                @click="modal = 'konfirmasi'; aksi = '{{ route('kurir.nonaktifkan', $k) }}'; judul = 'Nonaktifkan {{ $k->kode }}?'"
                                                class="rounded-lg border border-red-300 px-3 py-1 text-xs text-red-700 hover:bg-red-50">Nonaktifkan</button>
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $admin ? 7 : 6 }}" class="px-4 py-8 text-center text-slate-500">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex items-center justify-between text-sm text-slate-500">
        <span>Menampilkan {{ $daftar->firstItem() ?? 0 }}-{{ $daftar->lastItem() ?? 0 }} dari {{ $daftar->total() }} data</span>
        {{ $daftar->links() }}
    </div>

    @unless ($admin)
        <p class="mt-4 text-xs text-slate-500">Data kurir hanya dapat ditambah dan diubah oleh Admin.</p>
    @endunless

    @if ($admin)
        {{-- Modal konfirmasi nonaktifkan --}}
        <div x-show="modal === 'konfirmasi'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40">
            <div class="w-full max-w-sm rounded-xl bg-white p-6" @click.outside="modal = null">
                <h3 class="text-lg font-semibold" x-text="judul"></h3>
                <p class="mt-2 text-sm text-slate-600">Kurir nonaktif tidak dapat login dan tidak dapat ditugaskan paket. Data dan riwayat tetap ada.</p>
                <form method="POST" :action="aksi" class="mt-6 flex justify-end gap-2">
                    @csrf
                    <button type="button" @click="modal = null" class="rounded-lg border px-4 py-2 text-sm">Batal</button>
                    <button class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white">Ya, nonaktifkan</button>
                </form>
            </div>
        </div>

        {{-- Modal password sementara (buat akun / reset) --}}
        <div x-show="modal === 'password'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40">
            <div class="w-full max-w-sm rounded-xl bg-white p-6" @click.outside="modal = null">
                <h3 class="text-lg font-semibold" x-text="judul"></h3>
                <form method="POST" :action="aksi" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="password_sementara" class="mb-1 block text-sm font-medium">Password sementara (min. 8 karakter)</label>
                        <input id="password_sementara" name="password_sementara" type="text" autocomplete="off"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500">
                        <p class="mt-1 text-xs text-slate-500">Kurir wajib menggantinya saat login berikutnya.</p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="modal = null" class="rounded-lg border px-4 py-2 text-sm">Batal</button>
                        <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm text-white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection