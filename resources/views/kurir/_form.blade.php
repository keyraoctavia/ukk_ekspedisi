@php $k = $kurir ?? null; @endphp
<form method="POST" action="{{ $aksi }}" x-data="{ kirim: false }" @submit="kirim = true" class="space-y-4">
    @csrf
    @if ($k) @method('PUT') @endif

    @if ($k)
        <div>
            <label class="mb-1 block text-sm font-medium">Kode kurir</label>
            <input type="text" value="{{ $k->kode }}" disabled
                   class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-500">
        </div>
    @else
        <p class="rounded-lg bg-brand-50 px-3 py-2 text-sm text-brand-700">Kode kurir dibuat otomatis (KUR-01, KUR-02, dst.).</p>
    @endif

    @foreach (['nama' => 'Nama', 'telepon' => 'Nomor telepon'] as $kolom => $label)
        @php
            $nilaiAwal = $k ? ($kolom === 'nama' ? $k->user?->nama : $k->telepon) : '';
        @endphp
        <div>
            <label for="{{ $kolom }}" class="mb-1 block text-sm font-medium">{{ $label }} <span class="text-red-600">*</span></label>
            <input id="{{ $kolom }}" name="{{ $kolom }}" type="text" value="{{ old($kolom, $nilaiAwal) }}"
                   class="w-full rounded-lg border {{ $errors->has($kolom) ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500">
            @error($kolom)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    @endforeach

    <div>
        <label for="email" class="mb-1 block text-sm font-medium">Email <span class="text-xs font-normal text-slate-400">(opsional)</span></label>
        <input id="email" name="email" type="email" value="{{ old('email', $k?->user?->email) }}"
               class="w-full rounded-lg border {{ $errors->has('email') ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500">
        <p class="mt-1 text-xs text-slate-500">Dipakai kurir untuk reset password lewat aplikasi. Boleh dikosongkan.</p>
        @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="flex justify-end gap-2">
        <a href="{{ route('kurir.index') }}"
           class="inline-flex items-center rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Batal</a>
        <x-button type="submit" x-bind:disabled="kirim">Simpan</x-button>
    </div>
</form>