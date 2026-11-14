@extends('layouts.app')
@section('judul', 'Tambah Kurir')

@section('konten')
<div class="max-w-lg rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    @include('kurir._form', ['aksi' => route('kurir.store')])
</div>
@endsection