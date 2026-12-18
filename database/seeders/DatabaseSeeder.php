<?php

namespace Database\Seeders;

use App\Models\Nasabah;
use App\Models\Pengaturan;
use App\Models\TransaksiTabungan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Dua akun: Admin (akses penuh) dan Pengguna (akses terbatas)
        DB::table('users')->insert([
            ['name' => 'Admin', 'email' => 'admin@bankmini.test', 'password' => Hash::make('admin123'), 'role' => 'admin', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Pengguna', 'email' => 'pengguna@bankmini.test', 'password' => Hash::make('pengguna123'), 'role' => 'pengguna', 'created_at' => now(), 'updated_at' => now()],
        ]);

        foreach (Pengaturan::BAWAAN as $kunci => $nilai) {
            Pengaturan::updateOrCreate(['kunci' => $kunci], ['nilai' => (string) $nilai]);
        }

        $siswa = [
            ['Ahmad Fauzi', 'X', 'Akuntansi 1'],
            ['Siti Nurhaliza', 'X', 'Akuntansi 3'],
            ['Budi Santoso', 'XI', 'Manajemen Perkantoran 2'],
            ['Dewi Lestari', 'XII', 'Bisnis Digital 1'],
            ['Rizky Ramadhan', 'X', 'Rekayasa Perangkat Lunak'],
            ['Putri Amelia', 'XI', 'Kimia Industri 1'],
            ['Fajar Nugroho', 'XII', 'Rekayasa Perangkat Lunak'],
            ['Nadia Safitri', 'X', 'Bisnis Digital 3'],
            ['Andi Pratama', 'XI', 'Akuntansi 4'],
            ['Lina Marlina', 'XII', 'Manajemen Perkantoran 4'],
            ['Rafi Hidayat', 'X', 'Kimia Industri 2'],
            ['Salsabila Putri', 'XI', 'Bisnis Digital 2'],
        ];

        $petugas = ['Bu Rina', 'Pak Andi', 'Bu Sari'];

        foreach ($siswa as [$nama, $kelas, $jurusan]) {
            $n = Nasabah::create([
                'nama_siswa' => $nama,
                'kelas' => $kelas,
                'jurusan' => $jurusan,
            ]);

            $totalSetor = 0;
            for ($i = 0, $jumlah = rand(4, 8); $i < $jumlah; $i++) {
                $nominal = rand(2, 20) * 5000;
                $totalSetor += $nominal;

                TransaksiTabungan::create([
                    'id_nasabah' => $n->id,
                    'jenis_transaksi' => 'Setor',
                    'nominal' => $nominal,
                    'tanggal' => now()->subDays(rand(5, 150))->toDateString(),
                    'petugas' => $petugas[array_rand($petugas)],
                ]);
            }

            if (rand(0, 2) > 0) {
                $tarik = (int) (floor($totalSetor * rand(15, 45) / 100 / 5000) * 5000);
                if ($tarik > 0) {
                    TransaksiTabungan::create([
                        'id_nasabah' => $n->id,
                        'jenis_transaksi' => 'Tarik',
                        'nominal' => $tarik,
                        'tanggal' => now()->subDays(rand(0, 4))->toDateString(),
                        'petugas' => $petugas[array_rand($petugas)],
                    ]);
                }
            }
        }
    }
}
