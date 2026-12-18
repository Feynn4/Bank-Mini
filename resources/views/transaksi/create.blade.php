@extends('layouts.app')
@use('App\Support\Format')
@section('title', 'Transaksi Baru')
@section('heading', 'Transaksi Baru')

@section('content')
<div class="page-head anim">
    <div><h1>Catat Transaksi</h1><p>Ketik nama siswa atau no. rekening, lalu pilih dari saran yang muncul.</p></div>
</div>

<form method="POST" action="{{ route('transaksi.store') }}" class="row g-3" id="formTrx" autocomplete="off">
    @csrf
    <input type="hidden" name="id_nasabah" id="idNasabah" value="{{ old('id_nasabah', $dipilih['id'] ?? '') }}">

    <div class="col-lg-8 anim">
        <div class="card-x">
            <div class="mb-4">
                <label class="form-label" for="cariNasabah">Nama Siswa / No. Rekening</label>
                <div class="ac-wrap">
                    <i class="bi bi-search"></i>
                    <input type="text" id="cariNasabah" name="nama_nasabah"
                           class="form-control @error('nama_nasabah') is-invalid @enderror"
                           value="{{ old('nama_nasabah', $dipilih['nama_siswa'] ?? '') }}"
                           placeholder="Mulai ketik nama siswa atau no. rekening…" required autofocus>
                    <div class="ac-list" id="acList"></div>
                </div>
                @error('nama_nasabah')
                    <div class="text-danger small fw-bold mt-1">{{ $message }}
                        <a href="{{ route('nasabah.create') }}">Tambah nasabah baru</a>
                    </div>
                @enderror
            </div>

            <div class="mb-4">
                <label class="form-label d-block">Jenis Transaksi</label>
                <div class="seg">
                    <input type="radio" name="jenis_transaksi" id="jSetor" value="Setor" @checked(old('jenis_transaksi', $jenis) === 'Setor')>
                    <label class="s-setor" for="jSetor"><i class="bi bi-box-arrow-in-down me-1"></i> Setor</label>
                    <input type="radio" name="jenis_transaksi" id="jTarik" value="Tarik" @checked(old('jenis_transaksi', $jenis) === 'Tarik')>
                    <label class="s-tarik" for="jTarik"><i class="bi bi-box-arrow-up me-1"></i> Tarik</label>
                </div>
                @error('jenis_transaksi') <div class="text-danger small fw-bold mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="mb-4">
                <label class="form-label" for="nominal">Nominal</label>
                <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="text" inputmode="numeric" id="nominal" name="nominal" data-rupiah
                           class="form-control big-input @error('nominal') is-invalid @enderror"
                           value="{{ old('nominal') }}" placeholder="0" required>
                    @error('nominal') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="chips">
                    @foreach([5000, 10000, 20000, 50000, 100000, 200000] as $n)
                        <button type="button" class="chip-btn" data-nominal="{{ $n }}" data-target="#nominal">{{ Format::rupiah($n) }}</button>
                    @endforeach
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label" for="tanggal">Tanggal</label>
                    <input type="date" id="tanggal" name="tanggal" max="{{ now()->toDateString() }}"
                           class="form-control @error('tanggal') is-invalid @enderror"
                           value="{{ old('tanggal', now()->toDateString()) }}" required>
                    @error('tanggal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="petugas">Petugas</label>
                    @if(Format::admin())
                        <input type="text" id="petugas" name="petugas" class="form-control @error('petugas') is-invalid @enderror"
                               value="{{ old('petugas', Format::petugas()) }}" placeholder="Ketik nama petugas" required>
                        @error('petugas') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">Ketik manual. Nama ini otomatis dipakai juga di akun Pengguna.</div>
                    @else
                        <input type="text" id="petugas" class="form-control" value="{{ Format::petugas() }}" readonly>
                        <div class="form-text">Otomatis, sesuai petugas yang sedang bertugas (diatur Admin).</div>
                    @endif
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-brand" id="btnSimpan"><i class="bi bi-check2-circle me-1"></i> Simpan Transaksi</button>
                <a href="{{ route('transaksi.index') }}" class="btn btn-outline-x">Batal</a>
            </div>
        </div>
    </div>

    <div class="col-lg-4 anim">
        <div class="card-x pv-card sticky-card" id="cardNasabah">
            <div class="text-muted small fw-bold mb-3">NASABAH TERPILIH</div>
            <div id="cardKosong" class="empty py-4"><i class="bi bi-person-bounding-box"></i>Belum ada nasabah dipilih.</div>
            <div id="cardIsi" style="display:none">
                <div class="ava lg" id="cAva">?</div>
                <div class="pv-name" id="cNama"></div>
                <div class="text-muted small mono" id="cNo"></div>
                <div class="mt-2"><span class="chip chip-kelas" id="cKelas"></span> <span class="chip chip-jur" id="cJur"></span></div>
                <div class="saldo-box"><div class="lbl">SALDO SAAT INI</div><div class="val" id="cSaldo">Rp 0</div></div>
                <div class="saldo-box" id="boxSetelah"><div class="lbl">SALDO SETELAH TRANSAKSI</div><div class="val" id="cSetelah">Rp 0</div></div>
                <div class="text-danger small fw-bold mt-2" id="cWarn" style="display:none"><i class="bi bi-exclamation-triangle-fill me-1"></i>Saldo tidak mencukupi untuk penarikan ini.</div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var $ = function (s) { return document.querySelector(s); };
    var input = $('#cariNasabah'), hid = $('#idNasabah'), list = $('#acList');
    var nominal = $('#nominal'), btn = $('#btnSimpan');
    var items = [], aktif = -1, timer = null, saldo = null;
    var awal = @json($dipilih);

    function esc(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; }
    function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
    function jenis() { return $('input[name=jenis_transaksi]:checked').value; }
    function jumlah() { return parseInt((nominal.value || '').replace(/\D/g, ''), 10) || 0; }

    function tampilList(show) {
        list.style.display = show ? 'block' : 'none';
        if (show && BMS.hasG()) gsap.fromTo(list, { y: -8, opacity: 0 }, { y: 0, opacity: 1, duration: 0.2 });
    }

    function renderList() {
        if (!items.length) {
            list.innerHTML = '<div class="ac-empty">Tidak ada siswa yang cocok.</div>';
            tampilList(true); return;
        }
        list.innerHTML = items.map(function (n, i) {
            return '<div class="ac-item' + (i === aktif ? ' active' : '') + '" data-i="' + i + '">' +
                '<div class="ava" style="--h:' + n.hue + '">' + esc(n.inisial) + '</div>' +
                '<div><div class="ac-name">' + esc(n.nama_siswa) + '</div>' +
                '<div class="ac-meta">' + esc(n.rekening) + ' · ' + esc(n.kelas) + ' ' + esc(n.jurusan) + '</div></div>' +
                '<div class="ac-saldo">' + rp(n.saldo) + '</div></div>';
        }).join('');
        tampilList(true);
    }

    function kartu(n) {
        $('#cardKosong').style.display = n ? 'none' : 'block';
        $('#cardIsi').style.display = n ? 'block' : 'none';
        if (!n) return;
        var a = $('#cAva');
        a.textContent = n.inisial; a.style.setProperty('--h', n.hue);
        $('#cNama').textContent = n.nama_siswa;
        $('#cNo').textContent = n.rekening;
        $('#cKelas').textContent = n.kelas;
        $('#cJur').textContent = n.jurusan; $('#cJur').style.setProperty('--pc', n.warna || '#6b7280');
        $('#cSaldo').textContent = rp(n.saldo);
        if (BMS.hasG()) gsap.fromTo('#cardIsi', { y: 10, opacity: 0 }, { y: 0, opacity: 1, duration: 0.35, ease: 'power2.out' });
        hitung();
    }

    function hitung() {
        if (saldo === null) return;
        var setelah = jenis() === 'Setor' ? saldo + jumlah() : saldo - jumlah();
        var minus = setelah < 0;
        $('#cSetelah').textContent = rp(setelah);
        $('#boxSetelah').classList.toggle('warn', minus);
        $('#cWarn').style.display = minus ? 'block' : 'none';
        btn.disabled = minus;
    }

    function pilih(n) {
        hid.value = n.id; input.value = n.nama_siswa; saldo = n.saldo;
        tampilList(false); kartu(n);
        nominal.focus();
    }

    async function cari(q) {
        try {
            var r = await fetch('{{ route('nasabah.cari') }}?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
            items = await r.json(); aktif = -1; renderList();
        } catch (e) { /* abaikan */ }
    }

    input.addEventListener('input', function () {
        hid.value = ''; saldo = null; btn.disabled = false; kartu(null);
        clearTimeout(timer);
        var q = input.value.trim();
        if (!q) { tampilList(false); return; }
        timer = setTimeout(function () { cari(q); }, 180);
    });
    input.addEventListener('focus', function () { if (!hid.value && input.value.trim()) cari(input.value.trim()); });
    input.addEventListener('keydown', function (e) {
        if (list.style.display !== 'block' || !items.length) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); aktif = (aktif + 1) % items.length; renderList(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); aktif = (aktif - 1 + items.length) % items.length; renderList(); }
        else if (e.key === 'Enter' && aktif >= 0) { e.preventDefault(); pilih(items[aktif]); }
        else if (e.key === 'Escape') { tampilList(false); }
    });
    list.addEventListener('mousedown', function (e) {
        var el = e.target.closest('.ac-item');
        if (el) { e.preventDefault(); pilih(items[+el.dataset.i]); }
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.ac-wrap')) tampilList(false); });

    nominal.addEventListener('input', hitung);
    document.querySelectorAll('input[name=jenis_transaksi]').forEach(function (r) { r.addEventListener('change', hitung); });

    if (awal) { saldo = awal.saldo; kartu(awal); }
})();
</script>
@endpush
