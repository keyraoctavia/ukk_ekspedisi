@props(['label', 'nilai', 'keterangan' => null])
<div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <p class="text-sm text-slate-500">{{ $label }}</p>
    <p class="mt-1 text-3xl font-semibold tabular-nums">{{ $nilai }}</p>
    @if ($keterangan)<p class="mt-1 text-xs text-slate-500">{{ $keterangan }}</p>@endif
</div>