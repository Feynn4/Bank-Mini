<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Format
{
    private const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    private const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public static function rupiah(int|float|string|null $angka): string
    {
        return 'Rp ' . number_format((int) $angka, 0, ',', '.');
    }

    /** Warna tiap program keahlian. */
    private const WARNA_PROGRAM = [
        'Akuntansi' => '#ef4444',               // merah
        'Manajemen Perkantoran' => '#eab308',   // kuning
        'Bisnis Digital' => '#22c55e',          // hijau
        'Kimia Industri' => '#3b82f6',          // biru
        'Rekayasa Perangkat Lunak' => '#6b7280', // abu-abu
    ];

    public static function petaWarna(): array
    {
        return self::WARNA_PROGRAM;
    }

    public static function warnaProgram(?string $jurusan): string
    {
        return self::WARNA_PROGRAM[self::program((string) $jurusan)] ?? '#6b7280';
    }

    /** Nama petugas yang sedang bertugas (diatur Admin). */
    public static function petugas(): string
    {
        return \App\Models\Pengaturan::petugasBertugas();
    }

    public static function admin(): bool
    {
        return auth()->check() && auth()->user()->role === 'admin';
    }

    public static function bulanPenuh(int $bulan): string
    {
        return self::BULAN[$bulan - 1];
    }

    /** 1234567890 -> "1234 5678 90" */
    public static function rekening(?string $nomor): string
    {
        return trim(chunk_split(preg_replace('/\D/', '', (string) $nomor), 4, ' '));
    }

    public static function last4(?string $nomor): string
    {
        return substr(preg_replace('/\D/', '', (string) $nomor), -4);
    }

    public static function bulanSingkat(int $bulan): string
    {
        return substr(self::BULAN[$bulan - 1], 0, 3);
    }

    public static function tanggal($tanggal, bool $panjang = false, bool $denganHari = false): string
    {
        $d = $tanggal instanceof CarbonInterface ? $tanggal : Carbon::parse($tanggal);
        $bulan = $panjang ? self::BULAN[$d->month - 1] : self::bulanSingkat($d->month);
        $teks = $d->day . ' ' . $bulan . ' ' . $d->year;

        return $denganHari ? self::HARI[$d->dayOfWeek] . ', ' . $teks : $teks;
    }

    public static function kodeTrx(int $id): string
    {
        return 'TRX-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    public static function inisial(string $nama): string
    {
        $kata = preg_split('/\s+/', trim($nama)) ?: [];
        $huruf = mb_substr($kata[0] ?? '?', 0, 1) . (isset($kata[1]) ? mb_substr($kata[1], 0, 1) : '');

        return mb_strtoupper($huruf);
    }

    /** Warna avatar yang konsisten untuk tiap nama. */
    public static function hue(string $teks): int
    {
        return crc32($teks) % 360;
    }

    /** "Akuntansi 3" -> "Akuntansi" */
    public static function program(string $jurusan): string
    {
        return preg_replace('/\s\d+$/', '', $jurusan);
    }

    /** Unduh CSV (pemisah titik koma agar rapi di Excel Indonesia). */
    public static function csv(string $namaFile, array $header, iterable $baris): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $baris) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ';', '"', '\\');
            foreach ($baris as $b) {
                fputcsv($out, $b, ';', '"', '\\');
            }
            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
