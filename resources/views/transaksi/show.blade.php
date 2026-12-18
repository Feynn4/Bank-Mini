@extends('layouts.app')
@use('App\Support\Format')
@section('title', 'Bukti ' . Format::kodeTrx($transaksi->id))
@section('heading', 'Bukti Transaksi')

@section('content')
@php $setor = $transaksi->jenis_transaksi === 'Setor'; @endphp
<div class="card-x receipt anim mt-3">
    <div class="head">
        <svg class="check {{ $setor ? '' : 'out' }}" viewBox="0 0 52 52">
            <circle cx="26" cy="26" r="25"/>
            <path d="{{ $setor ? 'M14 27l8 8 16-17' : 'M16 26h20' }}"/>
        </svg>
        <h4 class="mb-0">{{ $setor ? 'Setoran Berhasil' : 'Penarikan Berhasil' }}</h4>
        <div class="text-muted small mono">{{ Format::kodeTrx($transaksi->id) }}</div>
    </div>

    <div class="dl-row"><span>Tanggal</span><span>{{ Format::tanggal($transaksi->tanggal, true) }}</span></div>
    <div class="dl-row"><span>Nasabah</span><span>{{ $transaksi->nasabah->nama_siswa }}</span></div>
    <div class="dl-row"><span>No. Rekening</span><span class="mono">{{ Format::rekening($transaksi->nasabah->no_rekening) }}</span></div>
    <div class="dl-row"><span>Kelas / Jurusan</span><span>{{ $transaksi->nasabah->kelas }} · {{ $transaksi->nasabah->jurusan }}</span></div>
    <div class="dl-row"><span>Jenis</span><span class="{{ $setor ? 'amt-up' : 'amt-down' }}">{{ $transaksi->jenis_transaksi }}</span></div>
    <div class="dl-row"><span>Petugas</span><span>{{ $transaksi->petugas }}</span></div>
    <div class="dl-row"><span>Saldo setelah transaksi</span><span>{{ Format::rupiah($saldoSetelah) }}</span></div>

    <div class="total">
        <span class="text-muted fw-bold">Nominal</span>
        <b class="{{ $setor ? 'amt-up' : 'amt-down' }}">{{ Format::rupiah($transaksi->nominal) }}</b>
    </div>
</div>

<div class="d-flex justify-content-center gap-2 flex-wrap mt-4 no-print anim">
    <button type="button" class="btn btn-outline-x" onclick="window.print()"><i class="bi bi-printer me-1"></i> Cetak</button>
    <a href="{{ route('transaksi.create') }}" class="btn btn-brand"><i class="bi bi-plus-lg me-1"></i> Transaksi Lagi</a>
    <a href="{{ route('nasabah.show', $transaksi->nasabah) }}" class="btn btn-outline-x">Lihat Nasabah</a>
    <a href="{{ route('transaksi.index') }}" class="btn btn-outline-x">Semua Transaksi</a>
</div>
@endsection
