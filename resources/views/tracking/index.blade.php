@extends('layouts.guest')
@section('judul', 'Cek Resi')

@section('konten')
<div class="mx-auto max-w-xl px-4 py-10">
    <div class="mb-2 flex flex-col items-center gap-2">
        <img src="{{ asset('logo.svg') }}" alt="Logo Priangan Kilat Express" class="size-16">
        <h1 class="text-center text-xl font-semibold text-brand-700">Priangan Kilat Express</h1>
    </div>
    <p class="mb-6 text-center text-sm text-slate-500">Cek status paket Anda</p>

    <form method="GET" action="{{ route('tracking.index') }}" class="flex gap-2">
        <input name="resi" value="{{ request('resi') }}" placeholder="Contoh: PKE-261114-0001" autocomplete="off"
               class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500">
        <button class="rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700">Lacak</button>
    </form>

    @if ($pesan)
        <div class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">{{ $pesan }}</div>
    @endif

    @if ($hasil)
        <div class="mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="font-semibold">{{ $hasil['no_resi'] }}</p>
                <x-badge-status :status="$hasil['status_kode']" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Telepon penerima: <span class="tabular-nums">{{ $hasil['telepon'] }}</span></p>

            <h2 class="mb-3 mt-5 font-semibold">Riwayat</h2>
            <ol class="space-y-4 border-l border-slate-200 pl-4">
                @foreach ($hasil['riwayat'] as $r)
                    <li>
                        <p class="text-sm font-medium">{{ $r['status'] }}</p>
                        <p class="text-xs text-slate-500">{{ $r['waktu'] }}</p>
                        @if ($r['catatan'])<p class="mt-1 text-sm text-slate-600">{{ $r['catatan'] }}</p>@endif
                    </li>
                @endforeach
            </ol>
        </div>
    @endif
</div>
@endsection