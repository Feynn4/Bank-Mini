@extends('layouts.app')
@use('App\Support\Format')
@section('title', 'Pengaturan')

@section('content')
<div class="page-head anim">
    <div><h1>Pengaturan</h1><p>Petugas yang bertugas dan batas level kartu nasabah.</p></div>
</div>

<form method="POST" action="{{ route('pengaturan.petugas') }}" class="card-x anim mb-3">
    @csrf @method('PUT')
    <h5 class="mb-1">Petugas yang bertugas</h5>
    <p class="text-muted small mb-3">Nama ini otomatis terisi di form transaksi akun Pengguna. Ganti kapan saja saat pergantian petugas, misalnya dari Pak Idris ke Pak Zuhan.</p>
    <div class="d-flex gap-2 flex-wrap">
        <input type="text" name="petugas" value="{{ old('petugas', $petugas) }}" maxlength="100"
               class="form-control @error('petugas') is-invalid @enderror" style="max-width:360px" placeholder="Nama petugas" required>
        <button type="submit" class="btn btn-brand"><i class="bi bi-check2-circle me-1"></i> Simpan</button>
    </div>
    @error('petugas') <div class="text-danger small fw-bold mt-1">{{ $message }}</div> @enderror
</form>

<div class="row g-3">
    <div class="col-lg-7 anim">
        <form method="POST" action="{{ route('pengaturan.update') }}" class="card-x">
            @csrf @method('PUT')
            <h5 class="mb-3">Saldo minimal tiap level</h5>

            @foreach([['batas_emerald', 'Emerald', 'Classic naik ke Emerald'], ['batas_gold', 'Gold', 'Emerald naik ke Gold'], ['batas_platinum', 'Platinum', 'Gold naik ke Platinum']] as [$nama, $label, $ket])
                <div class="mb-3">
                    <label class="form-label" for="{{ $nama }}">{{ $label }} <span class="text-muted fw-normal">— {{ $ket }}</span></label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="text" inputmode="numeric" id="{{ $nama }}" name="{{ $nama }}" data-rupiah data-tier
                               class="form-control @error($nama) is-invalid @enderror"
                               value="{{ old($nama, $batas[str_replace('batas_', '', $nama)]) }}" required>
                        @error($nama) <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                </div>
            @endforeach

            <div class="d-flex gap-2 flex-wrap">
                <button type="submit" class="btn btn-brand"><i class="bi bi-check2-circle me-1"></i> Simpan</button>
                <button type="submit" name="reset" value="1" class="btn btn-outline-x" formnovalidate data-no-loading
                        title="Bawaan: Emerald {{ Format::rupiah($bawaan['batas_emerald']) }}, Gold {{ Format::rupiah($bawaan['batas_gold']) }}, Platinum {{ Format::rupiah($bawaan['batas_platinum']) }}">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Kembalikan bawaan
                </button>
            </div>
        </form>

        <div class="card-x mt-3">
            <h5 class="mb-3">Akun</h5>
            @foreach($akun as $a)
                <div class="tier-row">
                    <span class="ava" style="--h:{{ Format::hue($a->name) }}">{{ Format::inisial($a->name) }}</span>
                    <div class="flex-grow-1"><div class="rng">{{ $a->name }}</div><small>{{ $a->email }}</small></div>
                    <span class="role-chip role-{{ $a->role }}">{{ $a->role === 'admin' ? 'Admin' : 'Pengguna' }}</span>
                </div>
            @endforeach
            <div class="text-muted small">Admin: akses penuh. Pengguna: melihat data &amp; mencatat transaksi.</div>
        </div>
    </div>

    <div class="col-lg-5 anim">
        <div class="card-x sticky-card">
            <h5 class="mb-3">Pratinjau level</h5>
            @foreach([['classic', 'Classic'], ['emerald', 'Emerald'], ['gold', 'Gold'], ['platinum', 'Platinum']] as [$k, $n])
                <div class="tier-row">
                    <div class="bcard static mini {{ $k }}">
                        <div class="bc-top"><span>{{ $n }}</span></div>
                        <div class="bc-mid"><span class="chip-ic" style="width:26px;height:19px"></span></div>
                        <div class="bc-name">Nama Siswa</div>
                    </div>
                    <div><div class="rng">{{ $n }}</div><small id="rng-{{ $k }}"></small></div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var $ = function (s) { return document.querySelector(s); };
    var num = function (el) { return parseInt((el.value || '').replace(/\D/g, ''), 10) || 0; };
    var rp = function (n) { return 'Rp ' + n.toLocaleString('id-ID'); };
    var e = $('#batas_emerald'), g = $('#batas_gold'), p = $('#batas_platinum');
    function perbarui() {
        $('#rng-classic').textContent = 'Saldo di bawah ' + rp(num(e));
        $('#rng-emerald').textContent = rp(num(e)) + ' – ' + rp(Math.max(0, num(g) - 1));
        $('#rng-gold').textContent = rp(num(g)) + ' – ' + rp(Math.max(0, num(p) - 1));
        $('#rng-platinum').textContent = 'Mulai ' + rp(num(p));
    }
    [e, g, p].forEach(function (el) { el.addEventListener('input', perbarui); });
    perbarui();
})();
</script>
@endpush
