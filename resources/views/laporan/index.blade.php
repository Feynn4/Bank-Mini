@extends('layouts.app')
@use('App\Support\Format')
@section('title', 'Laporan')
@section('heading', 'Laporan')

@section('content')
<div class="page-head anim">
    <div>
        <h1>Laporan Tabungan</h1>
        <p>Periode {{ Format::tanggal($f['dari'], true) }} – {{ Format::tanggal($f['sampai'], true) }}</p>
    </div>
    <div class="d-flex gap-2 flex-wrap no-print">
        @if(Format::admin())
            <a href="{{ route('laporan.export', $f) }}" class="btn btn-outline-x" data-no-transition><i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV</a>
        @endif
        <button type="button" class="btn btn-brand" onclick="window.print()"><i class="bi bi-printer me-1"></i> Cetak</button>
    </div>
</div>

<form method="GET" class="card-x filter-bar f-lap anim no-print">
    <div><label class="mini">Dari</label><input type="date" name="dari" value="{{ $f['dari'] }}" class="form-control"></div>
    <div><label class="mini">Sampai</label><input type="date" name="sampai" value="{{ $f['sampai'] }}" class="form-control"></div>
    <div>
        <label class="mini">Jurusan</label>
        <select name="jurusan" class="form-select">
            <option value="">Semua jurusan</option>
            @include('partials.jurusan-options', ['selected' => $f['jurusan'], 'withProgram' => true])
        </select>
    </div>
    <div>
        <label class="mini">Kelas</label>
        <select name="kelas" class="form-select">
            <option value="">Semua</option>
            @foreach(\App\Models\Nasabah::KELAS as $k)
                <option value="{{ $k }}" @selected($f['kelas'] === $k)>{{ $k }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mini">Jenis</label>
        <select name="jenis" class="form-select">
            <option value="">Semua</option>
            <option value="Setor" @selected($f['jenis'] === 'Setor')>Setor</option>
            <option value="Tarik" @selected($f['jenis'] === 'Tarik')>Tarik</option>
        </select>
    </div>
    <div class="align-self-end"><button class="btn btn-brand w-100" data-no-loading><i class="bi bi-funnel me-1"></i> Terapkan</button></div>
</form>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3 anim"><div class="card-x stat tilt">
        <div class="stat-ic ic-green"><i class="bi bi-box-arrow-in-down"></i></div>
        <div class="stat-label">Total Setoran</div>
        <div class="stat-val" data-count="{{ $totalSetor }}" data-prefix="Rp ">{{ Format::rupiah($totalSetor) }}</div>
    </div></div>
    <div class="col-6 col-lg-3 anim"><div class="card-x stat tilt">
        <div class="stat-ic ic-red"><i class="bi bi-box-arrow-up"></i></div>
        <div class="stat-label">Total Penarikan</div>
        <div class="stat-val" data-count="{{ $totalTarik }}" data-prefix="Rp ">{{ Format::rupiah($totalTarik) }}</div>
    </div></div>
    <div class="col-6 col-lg-3 anim"><div class="card-x stat stat-feature tilt">
        <div class="stat-ic"><i class="bi bi-safe2-fill"></i></div>
        <div class="stat-label">Saldo Mengendap Periode Ini</div>
        <div class="stat-val" data-count="{{ $totalSetor - $totalTarik }}" data-prefix="Rp ">{{ Format::rupiah($totalSetor - $totalTarik) }}</div>
    </div></div>
    <div class="col-6 col-lg-3 anim"><div class="card-x stat tilt">
        <div class="stat-ic ic-indigo"><i class="bi bi-receipt"></i></div>
        <div class="stat-label">Jumlah Transaksi</div>
        <div class="stat-val" data-count="{{ $semua->count() }}">{{ $semua->count() }}</div>
    </div></div>
</div>

<div class="card-x anim mb-3">
    <div class="card-head"><h5>Rekap per Program Keahlian</h5></div>
    @php $maksRekap = max(1, (int) $rekap->max(fn ($r) => max($r['setor'], $r['tarik']))); @endphp
    <div class="table-responsive">
        <table class="table-x">
            <thead><tr><th>Program Keahlian</th><th class="text-end">Transaksi</th><th style="min-width:200px">Setoran</th><th style="min-width:200px">Penarikan</th><th class="text-end">Selisih</th></tr></thead>
            <tbody>
            @forelse($rekap as $program => $r)
                <tr>
                    <td class="fw-bold"><span class="dot me-2" style="--c:{{ Format::warnaProgram($program) }}"></span>{{ $program }}</td>
                    <td class="text-end">{{ $r['jumlah'] }}</td>
                    <td><span class="amt-up">{{ Format::rupiah($r['setor']) }}</span><div class="bar-wrap"><div class="bar-fill" data-bar="{{ round($r['setor'] / $maksRekap * 100) }}" style="width:{{ round($r['setor'] / $maksRekap * 100) }}%"></div></div></td>
                    <td><span class="amt-down">{{ Format::rupiah($r['tarik']) }}</span><div class="bar-wrap"><div class="bar-fill red" data-bar="{{ round($r['tarik'] / $maksRekap * 100) }}" style="width:{{ round($r['tarik'] / $maksRekap * 100) }}%"></div></div></td>
                    <td class="text-end fw-bold">{{ Format::rupiah($r['setor'] - $r['tarik']) }}</td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty"><i class="bi bi-bar-chart"></i>Tidak ada data pada periode ini.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card-x anim">
    <div class="card-head"><h5>Rincian Transaksi</h5><span class="chip chip-jur">{{ $semua->count() }} data</span></div>
    <div class="table-responsive">
        <table class="table-x">
            <thead><tr><th>Tanggal</th><th>Nasabah</th><th>Kelas / Jurusan</th><th>Jenis</th><th class="text-end">Nominal</th><th>Petugas</th></tr></thead>
            <tbody>
            @forelse($semua as $t)
                <tr>
                    <td>{{ Format::tanggal($t->tanggal) }}</td>
                    <td><div class="fw-bold">{{ $t->nasabah->nama_siswa }}</div><div class="text-muted" style="font-size:.72rem">{{ Format::rekening($t->nasabah->no_rekening) }}</div></td>
                    <td>{{ $t->nasabah->kelas }} · <span class="chip chip-jur" style="--pc:{{ Format::warnaProgram($t->nasabah->jurusan) }}">{{ $t->nasabah->jurusan }}</span></td>
                    <td><span class="chip {{ $t->jenis_transaksi === 'Setor' ? 'chip-setor' : 'chip-tarik' }}">{{ $t->jenis_transaksi }}</span></td>
                    <td class="text-end {{ $t->jenis_transaksi === 'Setor' ? 'amt-up' : 'amt-down' }}">{{ Format::rupiah($t->nominal) }}</td>
                    <td>{{ $t->petugas }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><i class="bi bi-receipt"></i>Tidak ada transaksi pada periode ini.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
