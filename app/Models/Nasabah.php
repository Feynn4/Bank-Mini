<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nasabah extends Model
{
    protected $table = 'nasabah';

    protected $fillable = ['no_rekening', 'nama_siswa', 'kelas', 'jurusan'];

    public const KELAS = ['X', 'XI', 'XII'];

    /** Jurusan dikelompokkan per program keahlian (untuk <optgroup>). */
    public static function daftarJurusan(): array
    {
        $jumlahKelas = [
            'Akuntansi' => 4,
            'Manajemen Perkantoran' => 4,
            'Bisnis Digital' => 3,
            'Kimia Industri' => 2,
        ];

        $daftar = [];
        foreach ($jumlahKelas as $program => $jumlah) {
            for ($i = 1; $i <= $jumlah; $i++) {
                $daftar[$program][] = "$program $i";
            }
        }
        $daftar['Rekayasa Perangkat Lunak'] = ['Rekayasa Perangkat Lunak'];

        return $daftar;
    }

    public static function semuaJurusan(): array
    {
        return array_merge(...array_values(self::daftarJurusan()));
    }

    protected static function booted(): void
    {
        // Nomor rekening dibuat acak & unik otomatis untuk setiap nasabah baru
        static::creating(function (Nasabah $nasabah) {
            if (empty($nasabah->no_rekening)) {
                $nasabah->no_rekening = static::buatNomorRekening();
            }
        });
    }

    /** 10 digit acak (tidak diawali 0) dan dijamin belum dipakai. */
    public static function buatNomorRekening(): string
    {
        do {
            $nomor = (string) random_int(1000000000, 9999999999);
        } while (static::where('no_rekening', $nomor)->exists());

        return $nomor;
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(TransaksiTabungan::class, 'id_nasabah');
    }

    /** Tambahkan kolom total_setor & total_tarik lewat subquery. */
    public function scopeWithSaldo(Builder $query): Builder
    {
        return $query
            ->withSum(['transaksi as total_setor' => fn ($q) => $q->where('jenis_transaksi', 'Setor')], 'nominal')
            ->withSum(['transaksi as total_tarik' => fn ($q) => $q->where('jenis_transaksi', 'Tarik')], 'nominal');
    }

    /** Cari berdasarkan nama atau no. rekening (spasi/strip pada nomor diabaikan). */
    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        $kata = trim((string) $kata);
        if ($kata === '') {
            return $query;
        }

        $angka = preg_replace('/\D/', '', $kata);

        return $query->where(function ($w) use ($kata, $angka) {
            $w->where('nama_siswa', 'like', "%{$kata}%");
            if ($angka !== '') {
                $w->orWhere('no_rekening', 'like', "%{$angka}%");
            }
        });
    }

    /** Filter jurusan: nilai biasa ("Akuntansi 1") atau satu program penuh ("prog:Akuntansi"). */
    public function scopeFilterJurusan(Builder $query, ?string $nilai): Builder
    {
        if (!$nilai) {
            return $query;
        }

        return str_starts_with($nilai, 'prog:')
            ? $query->where('jurusan', 'like', substr($nilai, 5) . '%')
            : $query->where('jurusan', $nilai);
    }

    /** Level kartu berdasarkan saldo & batas minimal yang diatur Admin. */
    public static function infoTier(int $saldo): array
    {
        $b = Pengaturan::batasKartu();
        $persen = fn (int $dari, int $ke) => (int) max(0, min(100, round(($saldo - $dari) / max(1, $ke - $dari) * 100)));

        if ($saldo >= $b['platinum']) {
            return ['kunci' => 'platinum', 'nama' => 'Platinum', 'berikutnya' => null, 'kurang' => 0, 'persen' => 100];
        }
        if ($saldo >= $b['gold']) {
            return ['kunci' => 'gold', 'nama' => 'Gold', 'berikutnya' => 'Platinum', 'kurang' => $b['platinum'] - $saldo, 'persen' => $persen($b['gold'], $b['platinum'])];
        }
        if ($saldo >= $b['emerald']) {
            return ['kunci' => 'emerald', 'nama' => 'Emerald', 'berikutnya' => 'Gold', 'kurang' => $b['gold'] - $saldo, 'persen' => $persen($b['emerald'], $b['gold'])];
        }

        return ['kunci' => 'classic', 'nama' => 'Classic', 'berikutnya' => 'Emerald', 'kurang' => $b['emerald'] - max(0, $saldo), 'persen' => $persen(0, $b['emerald'])];
    }

    public function getTierAttribute(): array
    {
        return self::infoTier($this->saldo);
    }

    public function getSaldoAttribute(): int
    {
        if (array_key_exists('total_setor', $this->attributes) || array_key_exists('total_tarik', $this->attributes)) {
            return (int) ($this->attributes['total_setor'] ?? 0) - (int) ($this->attributes['total_tarik'] ?? 0);
        }

        return $this->hitungSaldo();
    }

    public function hitungSaldo(): int
    {
        $setor = (int) $this->transaksi()->where('jenis_transaksi', 'Setor')->sum('nominal');
        $tarik = (int) $this->transaksi()->where('jenis_transaksi', 'Tarik')->sum('nominal');

        return $setor - $tarik;
    }
}
