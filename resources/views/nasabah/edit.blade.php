@extends('layouts.app')
@section('title', 'Edit Nasabah')
@section('heading', 'Edit Nasabah')

@section('content')
<div class="page-head anim">
    <div><h1>Edit Nasabah</h1><p>Perbarui data {{ $nasabah->nama_siswa }}.</p></div>
</div>
@include('nasabah._form', ['action' => route('nasabah.update', $nasabah), 'method' => 'PUT'])
@endsection
