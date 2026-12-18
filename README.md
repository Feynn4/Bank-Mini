# Bank Mini Sekolah (Tabungan Siswa) — Laravel, versi 4

## Pasang
1. Salin folder `app`, `database`, `public`, `resources`, `routes` ke root project Laravel (sejajar `artisan`). Pilih Replace bila ditanya.
2. Di `.env`: database MySQL `tabungan_siswa` dan zona waktu:
   ```env
   APP_TIMEZONE=Asia/Jakarta
   ```
3. Jalankan:
   ```bash
   php artisan config:clear
   php artisan migrate:fresh --seed
   php artisan serve
   ```
   (`migrate:fresh` menghapus semua tabel di database tsb lalu membuat ulang beserta data contoh.)

## Akun
| Peran    | Email                  | Kata sandi   |
|----------|------------------------|--------------|
| Admin    | admin@bankmini.test    | admin123     |
| Pengguna | pengguna@bankmini.test | pengguna123  |

- **Admin**: akses penuh — tambah/ubah/hapus nasabah, batalkan transaksi, export CSV, atur level kartu.
- **Pengguna**: lihat dashboard, nasabah, laporan, dan mencatat transaksi (nama petugas terisi otomatis dari akun).
- Ganti akun kapan saja lewat menu avatar (kanan atas) > "Ganti akun".

## Level kartu (berdasarkan saldo)
Bawaan: Classic < Rp 100.000 · Emerald ≥ Rp 100.000 · Gold ≥ Rp 250.000 · Platinum ≥ Rp 500.000.
Admin bisa mengubahnya di menu **Pengaturan Kartu**; warna kartu nasabah berubah otomatis.

## Warna jurusan
Akuntansi merah · Manajemen Perkantoran kuning · Bisnis Digital hijau · Kimia Industri biru · Rekayasa Perangkat Lunak abu-abu
(diatur di `App\Support\Format::WARNA_PROGRAM`).

> Bootstrap, GSAP, dan font dimuat dari CDN, jadi komputer harus online.
