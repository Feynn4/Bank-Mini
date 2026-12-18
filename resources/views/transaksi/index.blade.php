@extends('layouts.app')
@use('App\Support\Format')
@section('title', 'Transaksi')
@section('heading', 'Transaksi Tabungan')

@section('content')
<div class="page-head anim">
    <div><h1>Transaksi Tabungan</h1><p>{{ $transaksi->total() }} transaksi{{ request()->hasAny(['q','jenis','dari','sampai']) ? ' sesuai filter' : '' }}</p></div>
    <a href="{{ route('transaksi.create') }}" class="btn btn-brand"><i class="bi bi-plus-lg me-1"></i> Transaksi Baru</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4 anim"><div class="card-x d-flex align-items-center gap-3">
        <div class="tx-ic in"><i class="bi bi-arrow-down-left"></i></div>
        <div><div class="text-muted small fw-bold">Total Setoran</div><div class="fw-bold fs-5" data-count="{{ $totalSetor }}" data-prefix="Rp ">{{ Format::rupiah($totalSetor) }}</div></div>
    </div></div>
    <div class="col-md-4 anim"><div class="card-x d-flex align-items-center gap-3">
        <div class="tx-ic out"><i class="bi bi-arrow-up-right"></i></div>
        <div><div class="text-muted small fw-bold">Total Penarikan</div><div class="fw-bold fs-5" data-count="{{ $totalTarik }}" data-prefix="Rp ">{{ Format::rupiah($totalTarik) }}</div></div>
    </div></div>
    <div class="col-md-4 anim"><div class="card-x d-flex align-items-center gap-3">
        <div class="tx-ic" style="background:rgba(99,102,241,.14);color:#6366f1"><i class="bi bi-safe2"></i></div>
        <div><div class="text-muted small fw-bold">Selisih (Setor − Tarik)</div><div class="fw-bold fs-5" data-count="{{ $totalSetor - $totalTarik }}" data-prefix="Rp ">{{ Format::rupiah($totalSetor - $totalTarik) }}</div></div>
    </div></div>
</div>

<form method="GET" class="card-x filter-bar f-trx anim">
    <div>
        <label class="mini">Cari nasabah <span class="kbd">/</span></label>
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama atau no. rekening" data-search>
    </div>
    <div>
        <label class="mini">Jenis</label>
        <select name="jenis" class="form-select" data-autosubmit>
            <option value="">Semua</option>
            <option value="Setor" @selected(request('jenis') === 'Setor')>Setor</option>
            <option value="Tarik" @selected(request('jenis') === 'Tarik')>Tarik</option>
        </select>
    </div>
    <div><label class="mini">Dari</label><input type="date" name="dari" value="{{ request('dari') }}" class="form-control" data-autosubmit></div>
    <div><label class="mini">Sampai</label><input type="date" name="sampai" value="{{ request('sampai') }}" class="form-control" data-autosubmit></div>
    <div class="d-flex gap-2 align-self-end">
        <button class="btn btn-brand" data-no-loading><i class="bi bi-funnel"></i></button>
        @if(request()->hasAny(['q','jenis','dari','sampai']))
            <a href="{{ route('transaksi.index') }}" class="btn btn-outline-x" title="Reset"><i class="bi bi-x-lg"></i></a>
        @endif
    </div>
</form>

<div class="card-x anim">
    <div class="table-responsive">
        <table class="table-x">
            <thead><tr><th>No.</th><th>Tanggal</th><th>Nasabah</th><th>Jenis</th><th class="text-end">Nominal</th><th>Petugas</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse($transaksi as $t)
                <tr>
                    <td class="mono small text-muted">{{ Format::kodeTrx($t->id) }}</td>
                    <td>{{ Format::tanggal($t->tanggal) }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="ava" style="--h: {{ Format::hue($t->nasabah->nama_siswa) }};width:34px;height:34px;font-size:.72rem">{{ Format::inisial($t->nasabah->nama_siswa) }}</div>
                            <div>
                                <a href="{{ route('nasabah.show', $t->nasabah) }}" class="fw-bold text-reset">{{ $t->nasabah->nama_siswa }}</a>
                                <div class="text-muted" style="font-size:.72rem">{{ Format::rekening($t->nasabah->no_rekening) }} · {{ $t->nasabah->kelas }}</div>
                            </div>
                        </div>
                    </td>
                    <td><span class="chip {{ $t->jenis_transaksi === 'Setor' ? 'chip-setor' : 'chip-tarik' }}">{{ $t->jenis_transaksi }}</span></td>
                    <td class="text-end {{ $t->jenis_transaksi === 'Setor' ? 'amt-up' : 'amt-down' }}">{{ $t->jenis_transaksi === 'Setor' ? '+' : '−' }}{{ Format::rupiah($t->nominal) }}</td>
                    <td>{{ $t->petugas }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('transaksi.show', $t) }}" class="icon-btn" title="Bukti transaksi"><i class="bi bi-receipt"></i></a>
                        @if(Format::admin())
                        <form method="POST" action="{{ route('transaksi.destroy', $t) }}" class="d-inline"
                              data-confirm="Batalkan transaksi {{ $t->jenis_transaksi }} {{ Format::rupiah($t->nominal) }} milik {{ $t->nasabah->nama_siswa }}?" data-title="Batalkan Transaksi">
                            @csrf @method('DELETE')
                            <button type="submit" data-no-loading class="icon-btn danger" title="Batalkan"><i class="bi bi-trash3"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty"><i class="bi bi-receipt-cutoff"></i>Belum ada transaksi yang cocok.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-center mt-3">{{ $transaksi->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
