@extends('layouts.app')
@section('judul', 'Ubah Pelanggan')

@section('konten')
<div class="max-w-lg rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    @include('pelanggan._form', ['aksi' => route('pelanggan.update', $pelanggan), 'pelanggan' => $pelanggan])
</div>
@endsection