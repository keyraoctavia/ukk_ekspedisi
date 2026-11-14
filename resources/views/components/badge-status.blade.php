@props(['status'])
@php
$peta = [
  'diterima'    => 'bg-slate-100 text-slate-700',
  'transit'     => 'bg-amber-100 text-amber-800',
  'dikirim'     => 'bg-blue-100 text-blue-800',
  'terkirim'    => 'bg-green-100 text-green-800',
  'gagal_kirim' => 'bg-red-100 text-red-800',
  'retur'       => 'bg-purple-100 text-purple-800',
];
$nilai = $status instanceof \App\Enums\StatusPaket ? $status : \App\Enums\StatusPaket::from($status);
@endphp
<span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $peta[$nilai->value] }}">{{ $nilai->label() }}</span>