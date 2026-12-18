@extends('layouts.app')
@use('App\Support\Format')
@section('title', $nasabah->nama_siswa)
@section('heading', 'Profil Nasabah')

@section('content')
@php $tier = \App\Models\Nasabah::infoTier($saldo); @endphp
<div class="row g-3 mb-3 align-items-stretch">
    <div class="col-lg-7 anim">
        <div class="card-x h-100 d-flex flex-column justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="ava lg" style="--h: {{ Format::hue($nasabah->nama_siswa) }}">{{ Format::inisial($nasabah->nama_siswa) }}</div>
                <div>
                    <h2 class="mb-2" style="font-size:1.5rem">{{ $nasabah->nama_siswa }}</h2>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="chip chip-kelas">Kelas {{ $nasabah->kelas }}</span>
                        <span class="chip chip-jur" style="--pc:{{ Format::warnaProgram($nasabah->jurusan) }}">{{ $nasabah->jurusan }}</span>
                        <span class="chip chip-tier t-{{ $tier['kunci'] }}">{{ $tier['nama'] }}</span>
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted small fw-bold">No. Rekening</span>
                <span class="mono fw-bold">{{ Format::rekening($nasabah->no_rekening) }}</span>
                <button type="button" class="icon-btn sm" data-copy="{{ $nasabah->no_rekening }}" data-label="{{ Format::rekening($nasabah->no_rekening) }}" title="Salin"><i class="bi bi-clipboard"></i></button>
            </div>
            <div>
                <div class="d-flex justify-content-between small fw-bold">
                    <span class="text-muted">Level kartu: {{ $tier['nama'] }}</span>
                    <span>{{ $tier['berikutnya'] ? Format::rupiah($tier['kurang']).' lagi menuju '.$tier['berikutnya'] : 'Level tertinggi' }}</span>
                </div>
                <div class="bar-wrap" style="height:9px"><div class="bar-fill" data-bar="{{ $tier['persen'] }}" style="width:{{ $tier['persen'] }}%"></div></div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('transaksi.create', ['nasabah' => $nasabah->id, 'jenis' => 'Setor']) }}" class="btn btn-brand"><i class="bi bi-plus-lg me-1"></i> Setor</a>
                <a href="{{ route('transaksi.create', ['nasabah' => $nasabah->id, 'jenis' => 'Tarik']) }}" class="btn btn-outline-x"><i class="bi bi-arrow-up-right me-1"></i> Tarik</a>
                @if(Format::admin())
                    <a href="{{ route('nasabah.edit', $nasabah) }}" class="btn btn-outline-x"><i class="bi bi-pencil me-1"></i> Edit</a>
                    <form method="POST" action="{{ route('nasabah.destroy', $nasabah) }}" class="d-inline"
                          data-confirm="Hapus nasabah {{ $nasabah->nama_siswa }}{{ $riwayat->total() ? ' beserta '.$riwayat->total().' transaksinya' : '' }}? Data yang dihapus tidak bisa dikembalikan." data-title="Hapus Nasabah">
                        @csrf @method('DELETE')
                        <button type="submit" data-no-loading class="btn btn-outline-x text-danger"><i class="bi bi-trash3 me-1"></i> Hapus</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-5 anim">
        <div class="bcard {{ $tier['kunci'] }} static" style="margin-inline:auto">
            <div class="bc-top"><span>{{ $tier['nama'] }}</span><span class="bc-brand"><i class="bi bi-piggy-bank-fill"></i> BANK MINI</span></div>
            <div class="bc-mid"><span class="chip-ic"></span><i class="bi bi-wifi bc-nfc"></i></div>
            <div class="bc-num-full mono">{{ Format::rekening($nasabah->no_rekening) }}</div>
            <div class="bc-bot"><span>{{ $nasabah->nama_siswa }}</span><span class="bc-saldo">{{ Format::rupiah($saldo) }}</span></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4 anim"><div class="card-x stat tilt">
        <div class="stat-ic ic-green"><i class="bi bi-box-arrow-in-down"></i></div>
        <div class="stat-label">Total Setoran</div>
        <div class="stat-val" data-count="{{ $totalSetor }}" data-prefix="Rp ">{{ Format::rupiah($totalSetor) }}</div>
    </div></div>
    <div class="col-md-4 anim"><div class="card-x stat tilt">
        <div class="stat-ic ic-red"><i class="bi bi-box-arrow-up"></i></div>
        <div class="stat-label">Total Penarikan</div>
        <div class="stat-val" data-count="{{ $totalTarik }}" data-prefix="Rp ">{{ Format::rupiah($totalTarik) }}</div>
    </div></div>
    <div class="col-md-4 anim"><div class="card-x stat stat-feature tilt">
        <div class="stat-ic"><i class="bi bi-safe2-fill"></i></div>
        <div class="stat-label">Saldo Saat Ini</div>
        <div class="stat-val" data-count="{{ $saldo }}" data-prefix="Rp ">{{ Format::rupiah($saldo) }}</div>
    </div></div>
</div>

<div class="row g-3">
    <div class="col-lg-5 anim">
        <div class="card-x h-100">
            <div class="card-head"><h5>Perkembangan Saldo</h5></div>
            @if($grafik->count())
                <div class="chart-box" style="height:260px"><canvas id="chartSaldo"></canvas></div>
            @else
                <div class="empty"><i class="bi bi-graph-up"></i>Belum ada transaksi.</div>
            @endif
        </div>
    </div>
    <div class="col-lg-7 anim">
        <div class="card-x h-100">
            <div class="card-head"><h5>Riwayat Transaksi</h5></div>
            <div class="table-responsive">
                <table class="table-x">
                    <thead><tr><th>Tanggal</th><th>Jenis</th><th class="text-end">Nominal</th><th>Petugas</th><th></th></tr></thead>
                    <tbody>
                    @forelse($riwayat as $t)
                        <tr>
                            <td>{{ Format::tanggal($t->tanggal) }}</td>
                            <td><span class="chip {{ $t->jenis_transaksi === 'Setor' ? 'chip-setor' : 'chip-tarik' }}">{{ $t->jenis_transaksi }}</span></td>
                            <td class="text-end {{ $t->jenis_transaksi === 'Setor' ? 'amt-up' : 'amt-down' }}">{{ Format::rupiah($t->nominal) }}</td>
                            <td>{{ $t->petugas }}</td>
                            <td class="text-end"><a href="{{ route('transaksi.show', $t) }}" class="icon-btn sm" title="Bukti"><i class="bi bi-receipt"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><i class="bi bi-receipt"></i>Belum ada transaksi.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center mt-3">{{ $riwayat->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
</div>
<a href="{{ route('nasabah.index') }}" class="btn btn-link px-0 mt-2 text-muted no-print">&larr; Kembali ke daftar nasabah</a>
@endsection

@if($grafik->count())
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    var d = @json($grafik);
    var css = function (n) { return getComputedStyle(document.documentElement).getPropertyValue(n).trim(); };
    function tema() {
        Chart.defaults.color = css('--muted');
        Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
        Chart.defaults.borderColor = 'rgba(148,163,184,.16)';
    }
    tema();
    var ctx = document.getElementById('chartSaldo').getContext('2d');
    var grad = ctx.createLinearGradient(0, 0, 0, 260);
    grad.addColorStop(0, 'rgba(16,185,129,.4)'); grad.addColorStop(1, 'rgba(16,185,129,0)');
    var c = new Chart(ctx, {
        type: 'line',
        data: { labels: d.map(function (x) { return x.tgl; }), datasets: [{ label: 'Saldo', data: d.map(function (x) { return x.saldo; }), borderColor: '#10b981', backgroundColor: grad, fill: true, tension: 0.35, pointRadius: 3, pointBackgroundColor: '#10b981', borderWidth: 3 }] },
        options: {
            responsive: true, maintainAspectRatio: false, animation: { duration: 1400, easing: 'easeOutQuart' },
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (x) { return ' Saldo: Rp ' + Math.round(x.parsed.y).toLocaleString('id-ID'); } } } },
            scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { callback: function (v) { return v >= 1e3 ? (v / 1e3) + ' rb' : v; } } } }
        }
    });
    document.addEventListener('themechange', function () { tema(); c.update(); });
})();
</script>
@endpush
@endif
