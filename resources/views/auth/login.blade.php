@extends('layouts.guest')
@section('title', 'Masuk')

@section('content')
<div class="login-wrap">
    <div class="login-card anim">
        <div class="login-art">
            <div style="position:relative">
                <span class="logo" style="width:46px;height:46px;font-size:1.3rem;background:rgba(255,255,255,.16)"><i class="bi bi-piggy-bank-fill"></i></span>
                <h2>Bank Mini Sekolah</h2>
                <p>Catat tabungan siswa, pantau saldo, dan lihat level kartu nasabah secara real-time.</p>
            </div>
            <div class="login-cards" aria-hidden="true">
                <div class="bcard static classic" style="position:absolute;left:0;top:34px;width:210px;height:130px;transform:rotate(-9deg);animation-delay:.2s"><div class="bc-top"><span>Classic</span><span class="bc-brand">BANK MINI</span></div><div class="bc-mid"><span class="chip-ic"></span></div></div>
                <div class="bcard static gold" style="position:absolute;left:70px;top:14px;width:210px;height:130px;transform:rotate(-2deg);animation-delay:.35s"><div class="bc-top"><span>Gold</span><span class="bc-brand">BANK MINI</span></div><div class="bc-mid"><span class="chip-ic"></span></div></div>
                <div class="bcard static platinum" style="position:absolute;left:140px;top:0;width:210px;height:130px;transform:rotate(6deg);animation-delay:.5s"><div class="bc-top"><span>Platinum</span><span class="bc-brand">BANK MINI</span></div><div class="bc-mid"><span class="chip-ic"></span></div></div>
            </div>
        </div>

        <div class="login-form">
            <h3>Selamat datang</h3>
            <p class="text-muted small mb-3">Pilih akun, lalu masukkan kata sandi.</p>

            @foreach($akun as $a)
                <button type="button" class="acc-item" data-fill-login="{{ $a->email }}">
                    <span class="ava" style="--h:{{ \App\Support\Format::hue($a->name) }}">{{ \App\Support\Format::inisial($a->name) }}</span>
                    <span class="flex-grow-1"><b>{{ $a->name }}</b><small>{{ $a->email }}</small></span>
                    <span class="role-chip role-{{ $a->role }}">{{ $a->role === 'admin' ? 'Admin' : 'Pengguna' }}</span>
                </button>
            @endforeach

            <form method="POST" action="{{ route('login.proses') }}" class="mt-3">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="loginEmail">Email</label>
                    <input type="email" id="loginEmail" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="loginPass">Kata sandi</label>
                    <input type="password" id="loginPass" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-brand w-100"><i class="bi bi-box-arrow-in-right me-1"></i> Masuk</button>
            </form>

            <div class="note-box mt-3">
                <i class="bi bi-info-circle"></i>
                <div>Akun contoh — Admin: <b>admin123</b> · Pengguna: <b>pengguna123</b></div>
            </div>
        </div>
    </div>
</div>
@endsection
