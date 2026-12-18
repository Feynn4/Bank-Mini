@use('App\Support\Format')
@php
    $noRek = $nasabah->no_rekening ?? '';
    $nama = old('nama_siswa', $nasabah->nama_siswa ?? '');
    $kelas = old('kelas', $nasabah->kelas ?? '');
    $jurusan = old('jurusan', $nasabah->jurusan ?? '');
@endphp

<form method="POST" action="{{ $action }}" class="row g-3" autocomplete="off">
    @csrf
    @if($method !== 'POST') @method($method) @endif

    <div class="col-lg-8 anim">
        <div class="card-x">
            @if($nasabah)
                <div class="mb-3">
                    <label class="form-label">No. Rekening</label>
                    <input type="text" class="form-control mono" value="{{ \App\Support\Format::rekening($noRek) }}" readonly>
                    <div class="form-text">Nomor rekening dibuat otomatis dan tidak bisa diubah.</div>
                </div>
            @else
                <div class="note-box mb-3">
                    <i class="bi bi-shuffle"></i>
                    <div>No. rekening <b>diacak otomatis</b> (10 digit, unik) begitu nasabah disimpan.</div>
                </div>
            @endif

            <div class="mb-3">
                <label class="form-label" for="nama_siswa">Nama Siswa</label>
                <input type="text" id="nama_siswa" name="nama_siswa" class="form-control @error('nama_siswa') is-invalid @enderror" value="{{ $nama }}" placeholder="Ketik nama lengkap siswa" required autofocus>
                @error('nama_siswa') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label d-block">Kelas</label>
                <div class="seg">
                    @foreach(\App\Models\Nasabah::KELAS as $k)
                        <input type="radio" name="kelas" id="kelas{{ $k }}" value="{{ $k }}" @checked($kelas === $k) required>
                        <label class="s-brand" for="kelas{{ $k }}" style="--x:0">{{ $k }}</label>
                    @endforeach
                </div>
                @error('kelas') <div class="text-danger small fw-bold mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="mb-4">
                <label class="form-label" for="jurusan">Jurusan</label>
                <select id="jurusan" name="jurusan" class="form-select @error('jurusan') is-invalid @enderror" required>
                    <option value="">— Pilih jurusan —</option>
                    @include('partials.jurusan-options', ['selected' => $jurusan, 'withProgram' => false])
                </select>
                @error('jurusan') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-brand"><i class="bi bi-check2-circle me-1"></i> Simpan</button>
                <a href="{{ route('nasabah.index') }}" class="btn btn-outline-x">Batal</a>
            </div>
        </div>
    </div>

    <div class="col-lg-4 anim">
        <div class="card-x pv-card sticky-card">
            <div class="text-muted small fw-bold mb-3">PRATINJAU KARTU NASABAH</div>
            <div class="ava lg" id="pvAva" style="--h: {{ Format::hue($nama ?: 'x') }}">{{ $nama ? Format::inisial($nama) : '?' }}</div>
            <div class="pv-name" id="pvNama">{{ $nama ?: 'Nama siswa' }}</div>
            <div class="mt-2">
                <span class="chip chip-kelas" id="pvKelas">{{ $kelas ?: 'Kelas' }}</span>
                <span class="chip chip-jur" id="pvJur" style="--pc:{{ $jurusan ? Format::warnaProgram($jurusan) : '#6b7280' }}">{{ $jurusan ?: 'Jurusan' }}</span>
            </div>
            <div class="saldo-box">
                <div class="lbl">NO. REKENING</div>
                <div class="val mono" id="pvNo">{{ $noRek ? \App\Support\Format::rekening($noRek) : '•••• •••• ••' }}</div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
(function () {
    var $ = function (s) { return document.querySelector(s); };
    var WARNA = @json(Format::petaWarna());
    var nama = $('#nama_siswa'), jur = $('#jurusan');

    function inisial(t) {
        var k = t.trim().split(/\s+/).filter(Boolean);
        return (k.length ? (k[0][0] + (k[1] ? k[1][0] : '')) : '?').toUpperCase();
    }
    function hue(t) { var h = 0; for (var i = 0; i < t.length; i++) h = (h * 31 + t.charCodeAt(i)) % 360; return h; }
    function bump(el) {
        if (window.BMS && BMS.hasG()) gsap.fromTo(el, { scale: 0.92 }, { scale: 1, duration: 0.35, ease: 'back.out(2.5)' });
    }

    nama.addEventListener('input', function () {
        var t = nama.value;
        $('#pvNama').textContent = t || 'Nama siswa';
        $('#pvAva').textContent = t ? inisial(t) : '?';
        $('#pvAva').style.setProperty('--h', hue(t || 'x'));
        bump($('#pvAva'));
    });
    jur.addEventListener('change', function () {
        var el = $('#pvJur'), prog = jur.value.replace(/\s\d+$/, '');
        el.textContent = jur.value || 'Jurusan';
        el.style.setProperty('--pc', WARNA[prog] || '#6b7280');
        bump(el);
    });
    document.querySelectorAll('input[name=kelas]').forEach(function (r) {
        r.addEventListener('change', function () { $('#pvKelas').textContent = r.value; bump($('#pvKelas')); });
    });
})();
</script>
@endpush
