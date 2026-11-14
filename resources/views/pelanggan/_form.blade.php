@php $p = $pelanggan ?? null; @endphp
<form method="POST" action="{{ $aksi }}" x-data="{ kirim: false }" @submit="kirim = true" class="space-y-4">
    @csrf
    @if ($p) @method('PUT') @endif

    @foreach (['nama' => 'Nama', 'telepon' => 'Nomor telepon'] as $kolom => $label)
        <div>
            <label for="{{ $kolom }}" class="mb-1 block text-sm font-medium">{{ $label }} <span class="text-red-600">*</span></label>
            <input id="{{ $kolom }}" name="{{ $kolom }}" type="text" value="{{ old($kolom, $p->$kolom ?? '') }}"
                   class="w-full rounded-lg border {{ $errors->has($kolom) ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500">
            @error($kolom)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    @endforeach

    <div class="flex justify-end gap-2">
        <a href="{{ route('pelanggan.index') }}"
           class="inline-flex items-center rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Batal</a>
        <x-button type="submit" x-bind:disabled="kirim">Simpan</x-button>
    </div>
</form>