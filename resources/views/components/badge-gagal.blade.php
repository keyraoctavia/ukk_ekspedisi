@props(['jumlah' => 0])
@if ((int) $jumlah > 0)
    <span {{ $attributes->class([
        'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium',
        'bg-amber-100 text-amber-800' => (int) $jumlah === 1,
        'bg-red-100 text-red-800' => (int) $jumlah >= 2,
    ]) }}>Pernah gagal {{ (int) $jumlah }}x kirim</span>
@endif
