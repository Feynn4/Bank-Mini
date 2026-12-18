@use('App\Support\Format')
@php
    $daftarProgram = \App\Models\Nasabah::daftarJurusan();
    $jumlahPerProgram = \App\Models\Nasabah::pluck('jurusan')->countBy(fn ($j) => Format::program($j));
    $adaTransaksiHariIni = \App\Models\TransaksiTabungan::whereDate('tanggal', today())->exists();
    $akunLogin = auth()->user();
    $adalahAdmin = $akunLogin->role === 'admin';
    $petugasBertugas = Format::petugas();
    $semuaAkun = \Illuminate\Support\Facades\DB::table('users')->orderBy('role')->get(['id', 'name', 'email', 'role']);
@endphp
<!DOCTYPE html>
<html lang="id" data-bs-theme="light" data-compact="0">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Bank Mini Sekolah</title>
    <script>try{var d=document.documentElement,t=localStorage.getItem('bms-theme'),c=localStorage.getItem('bms-compact');if(t)d.setAttribute('data-bs-theme',t);if(c)d.setAttribute('data-compact',c)}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body>
<div class="sky" aria-hidden="true">
    <div class="sun"></div><div class="stars"></div>
    <div class="cloud" style="--w:640px;--h:230px;--l:-6%;--tp:4%;--t:90s;--o:.95"><i></i></div>
    <div class="cloud" style="--w:520px;--h:190px;--l:52%;--tp:0%;--t:75s;--o:.85"><i></i></div>
    <div class="cloud" style="--w:700px;--h:260px;--l:72%;--tp:34%;--t:100s;--o:.8"><i></i></div>
    <div class="cloud" style="--w:560px;--h:200px;--l:-10%;--tp:50%;--t:85s;--o:.8"><i></i></div>
    <div class="cloud" style="--w:760px;--h:250px;--l:30%;--tp:70%;--t:110s;--o:.7"><i></i></div>
</div>
<div class="sidebar-backdrop"></div>

<div class="shell">
    <aside class="side" id="side">
        <div class="side-top">
            <a href="{{ route('dashboard') }}" class="brand"><span class="logo"><i class="bi bi-piggy-bank-fill"></i></span><span class="lbl">BANK MINI</span></a>
            <button type="button" class="icon-btn ghost d-none d-lg-inline-grid" data-compact-toggle title="Ciutkan / lebarkan menu"><i class="bi bi-layout-sidebar"></i></button>
        </div>

        <form class="search-box" action="{{ route('nasabah.index') }}" method="GET" role="search" data-spotlight
              data-url="{{ route('nasabah.cari') }}" data-show="{{ url('nasabah') }}">
            <i class="bi bi-search"></i>
            <input type="text" name="q" placeholder="Cari nasabah…" autocomplete="off" data-search>
            <span class="kbd">Ctrl K</span>
            <div class="spot-list"></div>
        </form>

        <div class="sec-title">Menu</div>
        <a href="{{ route('dashboard') }}" class="nav-i {{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="bi bi-house-door ic"></i><span class="lbl">Dashboard</span></a>
        <a href="{{ route('nasabah.index') }}" class="nav-i {{ request()->routeIs('nasabah.*') ? 'active' : '' }}"><i class="bi bi-people ic"></i><span class="lbl">Nasabah</span></a>
        <a href="{{ route('transaksi.index') }}" class="nav-i {{ request()->routeIs('transaksi.*') ? 'active' : '' }}"><i class="bi bi-arrow-left-right ic"></i><span class="lbl">Transaksi</span></a>
        <a href="{{ route('laporan.index') }}" class="nav-i {{ request()->routeIs('laporan.*') ? 'active' : '' }}"><i class="bi bi-file-earmark-bar-graph ic"></i><span class="lbl">Laporan</span></a>

        <button type="button" class="grp-head" data-grp="grpJurusan"><span>Program Keahlian</span><i class="bi bi-chevron-up"></i></button>
        <div class="grp-body" id="grpJurusan">
            @foreach($daftarProgram as $program => $items)
                <a href="{{ route('nasabah.index', ['jurusan' => count($items) > 1 ? 'prog:'.$program : $items[0]]) }}" class="nav-i sub">
                    <span class="dot" style="--c:{{ Format::warnaProgram($program) }}"></span>
                    <span class="lbl">{{ $program }}</span>
                    <span class="count">{{ $jumlahPerProgram[$program] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        <div class="sec-title">Lainnya</div>
        @if($adalahAdmin)
            <a href="{{ route('pengaturan.index') }}" class="nav-i {{ request()->routeIs('pengaturan.*') ? 'active' : '' }}"><i class="bi bi-sliders ic"></i><span class="lbl">Pengaturan</span></a>
            <a href="{{ route('nasabah.export') }}" class="nav-i" data-no-transition><i class="bi bi-download ic"></i><span class="lbl">Export Nasabah</span></a>
        @endif
        <a href="#" class="nav-i" data-theme-toggle><i class="bi bi-moon-stars-fill ic"></i><span class="lbl">Mode gelap</span><span class="switch lbl"></span></a>

        <div class="upgrade">
            <div class="u-ic"><i class="bi bi-stars"></i></div>
            <b>Catat transaksi</b>
            <small>Setoran &amp; penarikan siswa dalam hitungan detik.</small>
            <a href="{{ route('transaksi.create') }}" class="btn"><i class="bi bi-plus-lg"></i><span class="lbl ms-1">Transaksi Baru</span></a>
        </div>
    </aside>

    <div class="content">
        <header class="tabs-bar">
            <button type="button" class="round-btn d-lg-none" data-sidebar-toggle aria-label="Menu"><i class="bi bi-list"></i></button>
            <nav class="pill-tabs">
                <a href="{{ route('dashboard') }}" class="pill {{ request()->routeIs('dashboard') ? 'active' : '' }}"><span class="pi"><i class="bi bi-house-door"></i></span>Overview</a>
                <a href="{{ route('transaksi.index') }}" class="pill {{ request()->routeIs('transaksi.*') ? 'active' : '' }}"><span class="pi"><i class="bi bi-file-earmark-text"></i></span>Aktivitas</a>
                <a href="{{ route('nasabah.index') }}" class="pill {{ request()->routeIs('nasabah.*') ? 'active' : '' }}"><span class="pi"><i class="bi bi-credit-card-2-front"></i></span>Nasabah</a>
                <a href="{{ route('laporan.index') }}" class="pill {{ request()->routeIs('laporan.*') ? 'active' : '' }}"><span class="pi"><i class="bi bi-bar-chart-line"></i></span>Laporan</a>
            </nav>
            <div class="bar-right">
                @if($adalahAdmin)
                    <button type="button" class="duty-pill" data-bs-toggle="modal" data-bs-target="#petugasModal" title="Ganti petugas yang bertugas">
                        <i class="bi bi-person-badge"></i><span class="d-none d-md-inline">Petugas: <b>{{ $petugasBertugas }}</b></span><i class="bi bi-pencil-fill edit"></i>
                    </button>
                @else
                    <div class="duty-pill static" title="Petugas yang sedang bertugas">
                        <i class="bi bi-person-badge"></i><span class="d-none d-md-inline">Petugas: <b>{{ $petugasBertugas }}</b></span>
                    </div>
                @endif
                <button type="button" class="round-btn" data-theme-toggle aria-label="Ganti tema"><i class="bi bi-moon-stars-fill"></i></button>
                <a href="{{ route('transaksi.index', ['dari' => now()->toDateString(), 'sampai' => now()->toDateString()]) }}" class="round-btn" title="Transaksi hari ini">
                    <i class="bi bi-bell"></i>@if($adaTransaksiHariIni)<span class="pip"></span>@endif
                </a>
                <div class="dropdown">
                    <button type="button" class="user-btn" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="ava" style="--h:{{ Format::hue($akunLogin->name) }};width:32px;height:32px;font-size:.72rem">{{ Format::inisial($akunLogin->name) }}</span>
                        <span class="u-name d-none d-md-block">{{ $akunLogin->name }}<small>{{ $adalahAdmin ? 'Admin' : 'Pengguna' }}</small></span>
                        <i class="bi bi-chevron-down small text-muted"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="px-2 pb-2"><div class="fw-bold">{{ $akunLogin->name }}</div><span class="role-chip role-{{ $akunLogin->role }}">{{ $adalahAdmin ? 'Admin' : 'Pengguna' }}</span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#switchModal"><i class="bi bi-arrow-left-right"></i> Ganti akun</button></li>
                        @if($adalahAdmin)
                            <li><a class="dropdown-item" href="{{ route('pengaturan.index') }}"><i class="bi bi-sliders"></i> Pengaturan</a></li>
                        @endif
                        <li>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button type="submit" class="dropdown-item text-danger" data-no-loading><i class="bi bi-box-arrow-right"></i> Keluar</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="page">
            @yield('content')
        </main>
    </div>
</div>

<div class="toast-wrap" id="toastWrap">
    @if(session('success'))
        <div class="toast-x" data-toast><i class="bi bi-check-circle-fill"></i><span>{{ session('success') }}</span></div>
    @endif
    @if(session('error'))
        <div class="toast-x error" data-toast><i class="bi bi-exclamation-triangle-fill"></i><span>{{ session('error') }}</span></div>
    @endif
    @if($errors->any())
        <div class="toast-x error" data-toast><i class="bi bi-exclamation-circle-fill"></i><span>Periksa kembali isian form Anda.</span></div>
    @endif
</div>

@if($adalahAdmin)
<div class="modal fade" id="petugasModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content p-2">
            <div class="modal-body">
                <h5 class="mb-1">Petugas bertugas</h5>
                <p class="text-muted small mb-3">Nama ini otomatis dipakai di akun Pengguna.</p>
                <form method="POST" action="{{ route('pengaturan.petugas') }}">
                    @csrf @method('PUT')
                    <input type="text" name="petugas" value="{{ $petugasBertugas }}" maxlength="100" class="form-control mb-3" placeholder="Nama petugas" required>
                    <button type="submit" class="btn btn-brand w-100"><i class="bi bi-check2-circle me-1"></i> Simpan</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

<div class="modal fade" id="switchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-2">
            <div class="modal-body">
                <h5 class="mb-1">Ganti akun</h5>
                <p class="text-muted small mb-3">Pilih akun tujuan lalu masukkan kata sandinya.</p>
                <form method="POST" action="{{ route('akun.ganti') }}">
                    @csrf
                    <input type="hidden" name="email" id="switchEmail">
                    @foreach($semuaAkun as $a)
                        @php $aktif = $a->id === $akunLogin->id; @endphp
                        <button type="button" class="acc-item" @if($aktif) disabled @else data-switch="{{ $a->email }}" data-nama="{{ $a->name }}" @endif>
                            <span class="ava" style="--h:{{ Format::hue($a->name) }}">{{ Format::inisial($a->name) }}</span>
                            <span class="flex-grow-1"><b>{{ $a->name }}</b><small>{{ $a->email }}</small></span>
                            <span class="role-chip role-{{ $a->role }}">{{ $a->role === 'admin' ? 'Admin' : 'Pengguna' }}</span>
                            @if($aktif)<span class="chip chip-setor">Aktif</span>@endif
                        </button>
                    @endforeach
                    <div id="switchPass" style="display:none" class="mt-3">
                        <label class="form-label">Kata sandi untuk <b id="switchNama"></b></label>
                        <input type="password" name="password" class="form-control" required>
                        <button type="submit" class="btn btn-brand w-100 mt-3"><i class="bi bi-box-arrow-in-right me-1"></i> Masuk</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content p-2 text-center">
            <div class="modal-body">
                <div class="modal-icon"><i class="bi bi-trash3-fill"></i></div>
                <h5 id="confirmTitle" class="mb-1">Konfirmasi</h5>
                <p id="confirmText" class="text-muted small mb-3"></p>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-outline-x" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger-x" id="confirmYes">Ya, lanjutkan</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
