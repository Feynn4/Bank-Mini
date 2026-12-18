<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';
    protected $primaryKey = 'kunci';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['kunci', 'nilai'];

    /** Batas minimal saldo untuk tiap level kartu (bawaan). */
    public const BAWAAN = [
        'batas_emerald' => 100000,
        'batas_gold' => 250000,
        'batas_platinum' => 500000,
    ];

    public const KUNCI_PETUGAS = 'petugas_bertugas';

    /** Nama petugas yang sedang bertugas (diatur Admin, dipakai otomatis oleh akun Pengguna). */
    public static function petugasBertugas(): string
    {
        $nilai = static::where('kunci', self::KUNCI_PETUGAS)->value('nilai');
        if (filled($nilai)) {
            return $nilai;
        }

        return DB::table('users')->where('role', 'admin')->orderBy('id')->value('name') ?? 'Admin';
    }

    public static function setPetugasBertugas(string $nama): void
    {
        static::updateOrCreate(['kunci' => self::KUNCI_PETUGAS], ['nilai' => trim($nama)]);
    }

    /** @return array{emerald:int,gold:int,platinum:int} */
    public static function batasKartu(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $baris = static::pluck('nilai', 'kunci');

        return $cache = [
            'emerald' => (int) ($baris['batas_emerald'] ?? self::BAWAAN['batas_emerald']),
            'gold' => (int) ($baris['batas_gold'] ?? self::BAWAAN['batas_gold']),
            'platinum' => (int) ($baris['batas_platinum'] ?? self::BAWAAN['batas_platinum']),
        ];
    }
}
