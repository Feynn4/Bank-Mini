@extends('layouts.app')
@use('App\Support\Format')
@section('title', 'Nasabah')
@section('heading', 'Data Nasabah')

@section('content')
<div class="page-head anim">
    <div>
        <h1>Data Nasabah</h1>
        <p>{{ $nasabah->total() }} siswa{{ request()->hasAny(['q','jurusan','kelas']) ? ' sesuai filter' : ' terdaftar' }}</p>
    </div>
    @if(Format::admin())
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('nasabah.export', request()->only(['jurusan','kelas'])) }}" class="btn btn-outline-x" data-no-transition><i class="bi bi-download me-1"></i> Export CSV</a>
        <a href="{{ route('nasabah.create') }}" class="btn btn-brand"><i class="bi bi-person-plus-fill me-1"></i> Tambah Nasabah</a>
    </div>
    @endif
</div>

<form method="GET" class="card-x filter-bar anim">
    <div>
        <label class="mini">Cari <span class="kbd">/</span></label>
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama atau no. rekening" data-search>
    </div>
    <div>
        <label class="mini">Jurusan</label>
        <select name="jurusan" class="form-select" data-autosubmit>
            <option value="">Semua jurusan</option>
            @include('partials.jurusan-options', ['selected' => request('jurusan'), 'withProgram' => true])
        </select>
    </div>
    <div>
        <label class="mini">Kelas</label>
        <select name="kelas" class="form-select" data-autosubmit>
            <option value="">Semua</option>
            @foreach(\App\Models\Nasabah::KELAS as $k)
                <option value="{{ $k }}" @selected(request('kelas') === $k)>{{ $k }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mini">Urutkan</label>
        <select name="sort" class="form-select" data-autosubmit>
            <option value="">Terbaru</option>
            <option value="nama" @selected(request('sort') === 'nama')>Nama A–Z</option>
            <option value="saldo_tinggi" @selected(request('sort') === 'saldo_tinggi')>Saldo tertinggi</option>
            <option value="saldo_rendah" @selected(request('sort') === 'saldo_rendah')>Saldo terendah</option>
        </select>
    </div>
    <div class="d-flex gap-2 align-self-end">
        <button class="btn btn-brand" data-no-loading><i class="bi bi-search"></i></button>
        @if(request()->hasAny(['q','jurusan','kelas','sort']))
            <a href="{{ route('nasabah.index') }}" class="btn btn-outline-x" title="Reset"><i class="bi bi-x-lg"></i></a>
        @endif
    </div>
</form>

<div class="card-x anim">
    <div class="table-responsive">
        <table class="table-x">
            <thead>
                <tr><th>Nasabah</th><th>No. Rekening</th><th>Kelas / Jurusan</th><th style="min-width:170px">Saldo</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse($nasabah as $n)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <div class="ava" style="--h: {{ Format::hue($n->nama_siswa) }}">{{ Format::inisial($n->nama_siswa) }}</div>
                            <a href="{{ route('nasabah.show', $n) }}" class="fw-bold text-reset">{{ $n->nama_siswa }}</a>
                        </div>
                    </td>
                    <td>
                        <span class="mono">{{ Format::rekening($n->no_rekening) }}</span>
                        <button type="button" class="icon-btn sm ms-1" data-copy="{{ $n->no_rekening }}" data-label="{{ Format::rekening($n->no_rekening) }}" title="Salin"><i class="bi bi-clipboard"></i></button>
                    </td>
                    <td>
                        <span class="chip chip-kelas">{{ $n->kelas }}</span>
                        <span class="chip chip-jur" style="--pc:{{ Format::warnaProgram($n->jurusan) }}">{{ $n->jurusan }}</span>
                    </td>
                    <td>
                        <div class="fw-bold">{{ Format::rupiah($n->saldo) }} <span class="chip chip-tier t-{{ $n->tier['kunci'] }}">{{ $n->tier['nama'] }}</span></div>
                        <div class="bar-wrap"><div class="bar-fill" data-bar="{{ round(max(0, $n->saldo) / $saldoMaks * 100) }}" style="width:{{ round(max(0, $n->saldo) / $saldoMaks * 100) }}%"></div></div>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('transaksi.create', ['nasabah' => $n->id]) }}" class="icon-btn" title="Transaksi baru"><i class="bi bi-cash-coin"></i></a>
                        <a href="{{ route('nasabah.show', $n) }}" class="icon-btn" title="Riwayat"><i class="bi bi-eye"></i></a>
                        @if(Format::admin())
                        <a href="{{ route('nasabah.edit', $n) }}" class="icon-btn" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('nasabah.destroy', $n) }}" class="d-inline"
                              data-confirm="Hapus nasabah {{ $n->nama_siswa }}{{ $n->transaksi_count ? ' beserta '.$n->transaksi_count.' transaksinya (saldo '.Format::rupiah($n->saldo).')' : '' }}? Data yang dihapus tidak bisa dikembalikan." data-title="Hapus Nasabah">
                            @csrf @method('DELETE')
                            <button type="submit" data-no-loading class="icon-btn danger" title="Hapus"><i class="bi bi-trash3"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty"><i class="bi bi-person-x"></i>Tidak ada nasabah yang cocok.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-center mt-3">{{ $nasabah->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
