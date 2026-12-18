@extends('layouts.app')
@use('App\Support\Format')
@section('title', 'Dashboard')

@section('content')
@php
    $jml = count($kartu);
    $slots = array_values(array_filter([3, 2, 0, 1, 4], fn ($i) => $i < $jml));
    $pusat = array_search(0, $slots);
    $infoTier = 'Classic: di bawah '.Format::rupiah($batas['emerald'])
        .' · Emerald: mulai '.Format::rupiah($batas['emerald'])
        .' · Gold: mulai '.Format::rupiah($batas['gold'])
        .' · Platinum: mulai '.Format::rupiah($batas['platinum']);
@endphp

<div class="greet anim">
    <div>
        <h1><span data-greet>Halo</span>, {{ auth()->user()->name }}</h1>
        <p data-today>{{ Format::tanggal(now(), true, true) }}</p>
    </div>
    <div class="greet-actions">
        <a href="{{ route('transaksi.create', ['jenis' => 'Tarik']) }}" class="btn-pill light magnetic"><i class="bi bi-arrow-up-right"></i> Tarik</a>
        <a href="{{ route('transaksi.create', ['jenis' => 'Setor']) }}" class="btn-pill dark magnetic"><i class="bi bi-plus-lg"></i> Setor</a>
    </div>
</div>

<div class="deck-stage anim">
    <div class="deck" id="deck">
        @forelse($slots as $p => $idx)
            @php $kt = $kartu[$idx]; $jarak = abs($p - $pusat); @endphp
            <div class="bcard {{ $kt['tier'] }}" role="button" tabindex="0" data-k="{{ $idx }}" aria-label="Detail kartu {{ $kt['nama'] }}"
                 style="--x:{{ ($p - $pusat) * 152 }}px;--y:{{ $jarak * 26 }}px;--s:{{ 1 - $jarak * 0.09 }};--z:{{ 10 - $jarak }};--i:{{ $p }}">
                <div class="bc-top"><span>{{ $kt['tierNama'] }} · #{{ $idx + 1 }}</span><span class="bc-brand"><i class="bi bi-piggy-bank-fill"></i> BANK MINI</span></div>
                <div class="bc-mid"><span class="chip-ic"></span><i class="bi bi-wifi bc-nfc"></i></div>
                <div class="bc-name">{{ $kt['nama'] }}</div>
                <div class="bc-bot"><span class="mono">•••• {{ Format::last4($kt['rekeningAsli']) }}</span><span class="bc-saldo">{{ Format::rupiah($kt['saldo']) }}</span></div>
            </div>
        @empty
            <div class="empty-deck">Belum ada nasabah.
                @if(Format::admin())<a href="{{ route('nasabah.create') }}" class="text-decoration-underline">Tambah nasabah pertama</a>@endif
            </div>
        @endforelse
    </div>
    <div class="deck-cap left">Kartu nasabah teratas<i class="info-dot" data-tip="{{ $infoTier }}">i</i></div>
    <div class="deck-cap right">{{ $totalNasabah }} nasabah<small>klik kartu untuk detail</small></div>
</div>

<section class="deck-panel anim">
    <div class="kpi-row">
        @foreach($kpi as $k)
            <div class="kpi">
                <div class="kpi-top">
                    <span>{{ $k['label'] }}</span>
                    @if(!is_null($k['delta']))
                        @php $baik = $k['naikBaik'] ? $k['delta'] >= 0 : $k['delta'] <= 0; @endphp
                        <span class="delta {{ $baik ? 'up' : 'down' }}">{{ $k['delta'] >= 0 ? '+' : '' }}{{ number_format($k['delta'], 1, ',', '.') }}%</span>
                    @endif
                </div>
                <div class="kpi-main">
                    <div class="kpi-val" data-count="{{ $k['nilai'] }}" data-compact="1" @if($k['fmt'] === 'rp') data-cur="Rp" @endif
                         title="{{ $k['fmt'] === 'rp' ? Format::rupiah($k['nilai']) : $k['nilai'].' nasabah' }}">
                        {{ $k['fmt'] === 'rp' ? Format::rupiah($k['nilai']) : $k['nilai'] }}
                    </div>
                    <div class="spark" data-v="{{ json_encode($k['seri']) }}" data-tone="{{ $k['nada'] }}" data-fmt="{{ $k['fmt'] }}"></div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="dash-grid">
        <div class="panel flow">
            <div class="panel-head">
                <h5>Arus Kas per Program</h5>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="mini-seg" id="flowMode">
                        <button type="button" data-mode="setor" class="on">Setor</button>
                        <button type="button" data-mode="tarik">Tarik</button>
                        <button type="button" data-mode="both">Keduanya</button>
                    </div>
                    <select id="flowBulan" class="mini-select" aria-label="Pilih bulan"></select>
                </div>
            </div>
            <div class="flow-total"><div class="lbl" id="flowLabel">Uang masuk (setoran)</div><div class="big" id="flowBig">Rp 0</div></div>
            <div class="flow-grid" id="flowGrid"></div>
            <div class="flow-foot">
                <span>Ukuran: <b>Nominal</b></span>
                <span>Warna: tiap program · <i class="lg in"></i>Setor <i class="lg out"></i>Tarik</span>
                <span class="ms-auto" id="flowFoot"></span>
            </div>
        </div>

        <div class="right-col">
            <div class="right-top">
                <div class="panel">
                    <div class="panel-head"><h5>Perputaran Kas</h5><a href="{{ route('laporan.index') }}" class="icon-btn" title="Buka laporan"><i class="bi bi-arrow-up-right"></i></a></div>
                    <div class="gauge">
                        <svg id="gaugeSvg" viewBox="0 0 300 160" role="img" aria-label="Perbandingan setoran dan penarikan"></svg>
                        <div class="gauge-center"><i class="bi bi-wallet2"></i><small>TOTAL PERPUTARAN</small><b id="gaugeTotal">Rp 0</b></div>
                    </div>
                    <div class="gauge-legend">
                        <div data-seg="setor"><i class="lg dark" style="margin-left:0"></i><b id="gSetorPct">0%</b> Setor<br><span id="gSetorVal"></span></div>
                        <div data-seg="tarik" class="text-end"><i class="lg lite"></i><b id="gTarikPct">0%</b> Tarik<br><span id="gTarikVal"></span></div>
                    </div>
                </div>
                <div class="panel">
                    <div class="panel-head"><h5>Ringkasan Bulanan</h5><a href="{{ route('laporan.index') }}" class="icon-btn" title="Buka laporan"><i class="bi bi-arrow-up-right"></i></a></div>
                    <div class="heat-val" id="heatVal">Rp 0</div>
                    <div class="heat-legend"><span><i class="sq dark"></i>Naik</span><span><i class="sq hollow"></i>Turun</span></div>
                    <div class="heat" id="heat"></div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head trx-head">
                    <h5>Transaksi <small>{{ $netMingguIni >= 0 ? '+' : '−' }}{{ Format::rupiah(abs($netMingguIni)) }} bersih minggu ini</small></h5>
                    <a href="{{ route('transaksi.index') }}" class="small fw-bold">Lihat semua</a>
                </div>
                @forelse($terbaru as $t)
                    @php $setor = $t->jenis_transaksi === 'Setor'; @endphp
                    <a href="{{ route('transaksi.show', $t) }}" class="tx-item">
                        <div class="tx-ic {{ $setor ? 'in' : 'out' }}"><i class="bi {{ $setor ? 'bi-arrow-down-left' : 'bi-arrow-up-right' }}"></i></div>
                        <div class="flex-grow-1" style="min-width:0">
                            <div class="tx-name text-truncate">{{ $t->nasabah->nama_siswa }}</div>
                            <div class="tx-sub">{{ $t->jenis_transaksi }} · {{ Format::tanggal($t->tanggal) }} · {{ $t->petugas }}</div>
                        </div>
                        <div class="tx-amt {{ $setor ? 'amt-up' : 'amt-down' }}">{{ $setor ? '+' : '−' }}{{ Format::rupiah($t->nominal) }}<small>{{ $setor ? 'Setoran' : 'Penarikan' }}</small></div>
                    </a>
                @empty
                    <div class="empty"><i class="bi bi-receipt"></i>Belum ada transaksi.</div>
                @endforelse
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<div class="modal fade" id="cardModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-2 text-center">
            <div class="modal-body">
                <button type="button" class="btn-close position-absolute" style="right:18px;top:18px" data-bs-dismiss="modal" aria-label="Tutup"></button>
                <div class="bcard static cm-card classic" id="cmCard">
                    <div class="bc-top"><span id="cmCardTier"></span><span class="bc-brand"><i class="bi bi-piggy-bank-fill"></i> BANK MINI</span></div>
                    <div class="bc-mid"><span class="chip-ic"></span><i class="bi bi-wifi bc-nfc"></i></div>
                    <div class="bc-num-full mono" id="cmCardNum"></div>
                    <div class="bc-bot"><span id="cmCardName"></span><span class="bc-saldo" id="cmCardSaldo"></span></div>
                </div>
                <h4 class="mb-2" id="cmNama"></h4>
                <div class="cm-meta" id="cmMeta"></div>
                <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                    <span class="text-muted small fw-bold">No. Rekening</span>
                    <span class="mono fw-bold" id="cmRek"></span>
                    <button type="button" class="icon-btn sm" id="cmCopy" data-copy="" title="Salin"><i class="bi bi-clipboard"></i></button>
                </div>
                <div class="saldo-box text-start"><div class="lbl">SALDO</div><div class="val" id="cmSaldo"></div></div>
                <div class="cm-progress">
                    <div class="d-flex justify-content-between small fw-bold"><span class="text-muted">Menuju level berikutnya</span><span id="cmNext"></span></div>
                    <div class="bar-wrap"><div class="bar-fill" id="cmBar" style="width:0%" data-w="0"></div></div>
                </div>
                <div class="d-flex gap-2 justify-content-center flex-wrap mt-3">
                    <a href="#" id="cmSetor" class="btn btn-brand"><i class="bi bi-plus-lg me-1"></i> Setor</a>
                    <a href="#" id="cmTarik" class="btn btn-outline-x"><i class="bi bi-arrow-up-right me-1"></i> Tarik</a>
                    <a href="#" id="cmProfil" class="btn btn-outline-x">Profil</a>
                </div>
            </div>
        </div>
    </div>
</div>
<script>window.DASH = @json($dash);</script>
<script src="{{ asset('js/dashboard.js') }}"></script>
@endpush
