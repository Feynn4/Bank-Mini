@extends('layouts.app')
@section('title', 'Tambah Nasabah')
@section('heading', 'Tambah Nasabah')

@section('content')
<div class="page-head anim">
    <div><h1>Tambah Nasabah</h1><p>Daftarkan siswa baru sebagai nasabah bank mini.</p></div>
</div>
@include('nasabah._form', ['nasabah' => null, 'action' => route('nasabah.store'), 'method' => 'POST'])
@endsection
