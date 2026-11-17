@extends('layouts.app')
@section('judul', 'Impor Data Awal')

@section('konten')
<div class="max-w-3xl space-y-6">
    <form method="POST" action="{{ route('impor.store') }}" enctype="multipart/form-data" x-data="{ kirim: false }" @submit="kirim = true"
          class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        @csrf
        <p class="text-sm text-slate-600">Pilih tiga berkas CSV dari klien. Impor aman diulang: data yang sudah ada tidak digandakan.</p>

        @foreach (['kurir' => 'CSV Kurir', 'pelanggan' => 'CSV Pelanggan', 'paket' => 'CSV Paket Historis'] as $nama => $label)
            <div>
                <label for="{{ $nama }}" class="mb-1 block text-sm font-medium">{{ $label }} <span class="text-red-600">*</span></label>
                <input id="{{ $nama }}" name="{{ $nama }}" type="file" accept=".csv,.txt" class="block w-full text-sm">
                @error($nama)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        @endforeach

        <div class="flex justify-end"><x-button type="submit" x-bind:disabled="kirim">Impor</x-button></div>
    </form>

    @if ($ringkasan)
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 font-semibold">Ringkasan impor</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-xs uppercase text-slate-500">
                        <tr>
                            <th class="py-2 text-left">Berkas</th>
                            <th class="text-right">Dibaca</th>
                            <th class="text-right">Disimpan</th>
                            <th class="text-right">Resi ganda</th>
                            <th class="text-right">Sudah ada</th>
                            <th class="text-right">Perlu verifikasi</th>
                            <th class="text-right">Bermasalah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($ringkasan as $nama => $r)
                            <tr>
                                <td class="py-2 font-medium">{{ ucfirst($nama) }}</td>
                                <td class="text-right tabular-nums">{{ $r['dibaca'] }}</td>
                                <td class="text-right tabular-nums">{{ $r['disimpan'] }}</td>
                                <td class="text-right tabular-nums">{{ $r['resi_ganda'] }}</td>
                                <td class="text-right tabular-nums">{{ $r['sudah_ada'] }}</td>
                                <td class="text-right tabular-nums">{{ $r['perlu_verifikasi'] }}</td>
                                <td class="text-right tabular-nums">{{ count($r['bermasalah']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @foreach ($ringkasan as $nama => $r)
                @foreach ($r['bermasalah'] as $m)
                    <p class="mt-2 text-xs text-amber-700">{{ ucfirst($nama) }} · {{ $m }}</p>
                @endforeach
            @endforeach
        </div>
    @endif
</div>
@endsection