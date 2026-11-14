@props(['variant' => 'primary', 'type' => 'button'])
@php
$kelas = match ($variant) {
    'primary' => 'bg-brand-600 text-white hover:bg-brand-700',
    'secondary' => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
    'danger' => 'bg-red-600 text-white hover:bg-red-700',
    default => '',
};
@endphp
<button type="{{ $type }}" {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:opacity-50 $kelas"]) }}>
    {{ $slot }}
</button>