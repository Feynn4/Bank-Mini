<?php

namespace App\Http\Controllers;

use App\Models\Nasabah;
use App\Models\Pengaturan;
use App\Models\TransaksiTabungan;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransaksiTabunganController extends Controller
{
    public function index(Request $request)
    {
        $dasar = TransaksiTabungan::query()
            ->when($request->jenis, fn ($q, $j) => $q->where('jenis_transaksi', $j))
            ->when($request->dari, fn ($q, $d) => $q->whereDate('tanggal', '>=', $d))
            ->when($request->sampai, fn ($q, $d) => $q->whereDate('tanggal', '<=', $d))
            ->when($request->q, fn ($q, $kw) => $q->whereHas('nasabah', fn ($n) => $n->cari($kw)));

        $totalSetor = (int) (clone $dasar)->where('jenis_transaksi', 'Setor')->sum('nominal');
        $totalTarik = (int) (clone $dasar)->where('jenis_transaksi', 'Tarik')->sum('nominal');

        $transaksi = $dasar->with('nasabah')
            ->latest('tanggal')->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('transaksi.index', compact('transaksi', 'totalSetor', 'totalTarik'));
    }

    public function create(Request $request)
    {
        $dipilih = $request->nasabah ? Nasabah::withSaldo()->find($request->nasabah) : null;

        return view('transaksi.create', [
            'jenis' => in_array($request->jenis, ['Setor', 'Tarik'], true) ? $request->jenis : 'Setor',
            'dipilih' => $dipilih ? [
                'id' => $dipilih->id,
                'nama_siswa' => $dipilih->nama_siswa,
                'no_rekening' => $dipilih->no_rekening,
                'rekening' => Format::rekening($dipilih->no_rekening),
                'kelas' => $dipilih->kelas,
                'jurusan' => $dipilih->jurusan,
                'warna' => Format::warnaProgram($dipilih->jurusan),
                'saldo' => $dipilih->saldo,
                'hue' => Format::hue($dipilih->nama_siswa),
                'inisial' => Format::inisial($dipilih->nama_siswa),
            ] : null,
        ]);
    }

    public function store(Request $request)
    {
        // Nominal bisa datang dengan titik pemisah ribuan (mis. "10.000")
        $request->merge(['nominal' => preg_replace('/\D/', '', (string) $request->nominal)]);

        $admin = Format::admin();

        $data = $request->validate([
            'id_nasabah' => ['nullable', 'integer'],
            'nama_nasabah' => ['required', 'string', 'max:100'],
            'jenis_transaksi' => ['required', Rule::in(['Setor', 'Tarik'])],
            'nominal' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            // Admin mengetik nama petugas sendiri; Pengguna otomatis mengikuti petugas yang bertugas
            'petugas' => $admin ? ['required', 'string', 'max:100'] : ['nullable'],
        ]);

        $nasabah = $this->temukanNasabah($data);

        $petugas = $admin ? trim($data['petugas']) : Format::petugas();

        $transaksi = DB::transaction(function () use ($data, $nasabah, $petugas) {
            // Kunci baris nasabah agar saldo konsisten bila ada transaksi bersamaan
            $terkunci = Nasabah::lockForUpdate()->findOrFail($nasabah->id);
            $saldo = $terkunci->hitungSaldo();

            if ($data['jenis_transaksi'] === 'Tarik' && $data['nominal'] > $saldo) {
                throw ValidationException::withMessages([
                    'nominal' => 'Saldo ' . $terkunci->nama_siswa . ' tidak mencukupi. Saldo saat ini: ' . Format::rupiah($saldo),
                ]);
            }

            return TransaksiTabungan::create([
                'id_nasabah' => $terkunci->id,
                'jenis_transaksi' => $data['jenis_transaksi'],
                'nominal' => $data['nominal'],
                'tanggal' => $data['tanggal'],
                'petugas' => $petugas,
            ]);
        });

        $pesan = 'Transaksi berhasil dicatat.';

        // Admin mengganti nama petugas -> akun Pengguna ikut memakai nama yang baru
        if ($admin && $petugas !== Pengaturan::petugasBertugas()) {
            Pengaturan::setPetugasBertugas($petugas);
            $pesan .= " Petugas bertugas sekarang: {$petugas} (juga dipakai akun Pengguna).";
        }

        return redirect()->route('transaksi.show', $transaksi)->with('success', $pesan);
    }

    /** Bukti transaksi (struk). */
    public function show(TransaksiTabungan $transaksi)
    {
        $transaksi->load('nasabah');

        $tgl = $transaksi->tanggal->toDateString();
        $saldoSetelah = $transaksi->nasabah->transaksi()
            ->where(fn ($q) => $q->where('tanggal', '<', $tgl)
                ->orWhere(fn ($x) => $x->where('tanggal', $tgl)->where('id', '<=', $transaksi->id)))
            ->get()
            ->sum(fn ($r) => $r->jenis_transaksi === 'Setor' ? $r->nominal : -$r->nominal);

        return view('transaksi.show', compact('transaksi', 'saldoSetelah'));
    }

    /** Batalkan transaksi — hanya jika saldo nasabah tidak menjadi minus. */
    public function destroy(TransaksiTabungan $transaksi)
    {
        $berhasil = DB::transaction(function () use ($transaksi) {
            $nasabah = Nasabah::lockForUpdate()->findOrFail($transaksi->id_nasabah);

            if ($transaksi->jenis_transaksi === 'Setor' && $nasabah->hitungSaldo() - $transaksi->nominal < 0) {
                return false;
            }

            $transaksi->delete();

            return true;
        });

        return $berhasil
            ? redirect()->route('transaksi.index')->with('success', 'Transaksi dibatalkan.')
            : back()->with('error', 'Transaksi setoran ini tidak bisa dibatalkan karena saldo nasabah akan menjadi minus.');
    }

    private function temukanNasabah(array $data): Nasabah
    {
        if (!empty($data['id_nasabah']) && ($n = Nasabah::find($data['id_nasabah']))) {
            return $n;
        }

        // Tidak memilih dari saran: cocokkan dengan nama lengkap atau no. rekening
        $kata = trim($data['nama_nasabah']);
        $angka = preg_replace('/\D/', '', $kata);
        $cocok = Nasabah::where(function ($q) use ($kata, $angka) {
            $q->whereRaw('LOWER(nama_siswa) = ?', [mb_strtolower($kata)]);
            if (strlen($angka) >= 6) {
                $q->orWhere('no_rekening', $angka);
            }
        })->get();

        if ($cocok->count() === 1) {
            return $cocok->first();
        }

        throw ValidationException::withMessages([
            'nama_nasabah' => $cocok->isEmpty()
                ? "Nasabah \"{$kata}\" tidak ditemukan. Pilih dari daftar saran, atau tambahkan nasabah baru terlebih dahulu."
                : 'Ada lebih dari satu siswa dengan nama ini. Pilih dari daftar saran atau ketik no. rekening.',
        ]);
    }
}
