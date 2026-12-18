<?php

namespace App\Http\Controllers;

use App\Models\Nasabah;
use App\Models\Pengaturan;
use App\Models\TransaksiTabungan;
use App\Support\Format;

class DashboardController extends Controller
{
    public function index()
    {
        $totalSetoran = (int) TransaksiTabungan::where('jenis_transaksi', 'Setor')->sum('nominal');
        $totalPenarikan = (int) TransaksiTabungan::where('jenis_transaksi', 'Tarik')->sum('nominal');
        $totalSaldo = $totalSetoran - $totalPenarikan; // saldo mengendap

        $jumlahHariIni = TransaksiTabungan::whereDate('tanggal', today())->count();

        /* ---------- 7 bulan terakhir (arus kas per program keahlian) ---------- */
        $programs = array_keys(Nasabah::daftarJurusan());
        $singkat = [
            'Manajemen Perkantoran' => 'Manajemen Perk.',
            'Rekayasa Perangkat Lunak' => 'RPL',
        ];

        $mulaiBulan = now()->startOfMonth()->subMonths(6);
        $trx = TransaksiTabungan::with('nasabah:id,jurusan')
            ->where('tanggal', '>=', $mulaiBulan->toDateString())
            ->get(['id', 'id_nasabah', 'jenis_transaksi', 'nominal', 'tanggal']);

        $bulan = [];
        $totSetor = [];
        $totTarik = [];
        $flowSetor = array_fill_keys($programs, array_fill(0, 7, 0));
        $flowTarik = array_fill_keys($programs, array_fill(0, 7, 0));

        for ($i = 0; $i < 7; $i++) {
            $b = $mulaiBulan->copy()->addMonths($i);
            $kunci = $b->format('Y-m');
            $bulan[] = [
                'label' => Format::bulanSingkat($b->month),
                'penuh' => Format::bulanPenuh($b->month) . ' ' . $b->year,
            ];

            $perBulan = $trx->filter(fn ($t) => $t->tanggal->format('Y-m') === $kunci);
            $totSetor[] = (int) $perBulan->where('jenis_transaksi', 'Setor')->sum('nominal');
            $totTarik[] = (int) $perBulan->where('jenis_transaksi', 'Tarik')->sum('nominal');

            foreach ($perBulan as $t) {
                $p = Format::program($t->nasabah->jurusan ?? '');
                if (!isset($flowSetor[$p])) {
                    continue;
                }
                if ($t->jenis_transaksi === 'Setor') {
                    $flowSetor[$p][$i] += $t->nominal;
                } else {
                    $flowTarik[$p][$i] += $t->nominal;
                }
            }
        }

        /* ---------- 8 minggu terakhir (sparkline KPI) ---------- */
        $mulaiMinggu = now()->startOfWeek()->subWeeks(7);
        $saldoKum = (int) TransaksiTabungan::where('tanggal', '<', $mulaiMinggu->toDateString())->where('jenis_transaksi', 'Setor')->sum('nominal')
            - (int) TransaksiTabungan::where('tanggal', '<', $mulaiMinggu->toDateString())->where('jenis_transaksi', 'Tarik')->sum('nominal');

        $mingguRows = TransaksiTabungan::where('tanggal', '>=', $mulaiMinggu->toDateString())
            ->get(['id_nasabah', 'jenis_transaksi', 'nominal', 'tanggal']);

        $spark = ['label' => [], 'saldo' => [], 'setor' => [], 'tarik' => [], 'aktif' => []];
        for ($i = 0; $i < 8; $i++) {
            $awal = $mulaiMinggu->copy()->addWeeks($i);
            $akhir = $awal->copy()->addWeek();
            $w = $mingguRows->filter(fn ($t) => $t->tanggal->gte($awal) && $t->tanggal->lt($akhir));

            $s = (int) $w->where('jenis_transaksi', 'Setor')->sum('nominal');
            $k = (int) $w->where('jenis_transaksi', 'Tarik')->sum('nominal');
            $saldoKum += $s - $k;

            $spark['label'][] = Format::tanggal($awal) . ' – ' . Format::tanggal($akhir->copy()->subDay());
            $spark['saldo'][] = $saldoKum;
            $spark['setor'][] = $s;
            $spark['tarik'][] = $k;
            $spark['aktif'][] = $w->pluck('id_nasabah')->unique()->count();
        }
        $netMingguIni = end($spark['setor']) - end($spark['tarik']);

        /* ---------- Nasabah aktif 30 hari terakhir vs 30 hari sebelumnya ---------- */
        $aktif = TransaksiTabungan::where('tanggal', '>=', now()->subDays(29)->toDateString())->distinct()->count('id_nasabah');
        $aktifLalu = TransaksiTabungan::whereBetween('tanggal', [now()->subDays(59)->toDateString(), now()->subDays(30)->toDateString()])->distinct()->count('id_nasabah');

        /* ---------- Delta ---------- */
        $netBulanIni = $totSetor[6] - $totTarik[6];
        $saldoAwalBulan = $totalSaldo - $netBulanIni;

        $semuaNasabah = Nasabah::withSaldo()->get();
        $peringkat = $semuaNasabah->sortByDesc('saldo')->take(5)->values();

        $kpi = [
            ['kunci' => 'saldo', 'label' => 'Total Saldo', 'nilai' => $totalSaldo, 'delta' => $this->pct($netBulanIni, $saldoAwalBulan), 'naikBaik' => true, 'seri' => $spark['saldo'], 'nada' => 'g', 'fmt' => 'rp'],
            ['kunci' => 'setor', 'label' => 'Total Setoran', 'nilai' => $totalSetoran, 'delta' => $this->pct($totSetor[6], $totSetor[5]), 'naikBaik' => true, 'seri' => $spark['setor'], 'nada' => 'g', 'fmt' => 'rp'],
            ['kunci' => 'tarik', 'label' => 'Total Penarikan', 'nilai' => $totalPenarikan, 'delta' => $this->pct($totTarik[6], $totTarik[5]), 'naikBaik' => false, 'seri' => $spark['tarik'], 'nada' => 'r', 'fmt' => 'rp'],
            ['kunci' => 'aktif', 'label' => 'Nasabah Aktif', 'nilai' => $aktif, 'delta' => $this->pct($aktif, $aktifLalu), 'naikBaik' => true, 'seri' => $spark['aktif'], 'nada' => 'g', 'fmt' => 'num'],
        ];

        $kartu = $peringkat->map(function ($n) {
            $t = Nasabah::infoTier($n->saldo);

            return [
                'nama' => $n->nama_siswa,
                'kelas' => $n->kelas,
                'jurusan' => $n->jurusan,
                'warna' => Format::warnaProgram($n->jurusan),
                'rekening' => Format::rekening($n->no_rekening),
                'rekeningAsli' => $n->no_rekening,
                'saldo' => $n->saldo,
                'tier' => $t['kunci'],
                'tierNama' => $t['nama'],
                'berikutnya' => $t['berikutnya'],
                'kurang' => $t['kurang'],
                'persen' => $t['persen'],
                'url' => route('nasabah.show', $n),
                'setor' => route('transaksi.create', ['nasabah' => $n->id, 'jenis' => 'Setor']),
                'tarik' => route('transaksi.create', ['nasabah' => $n->id, 'jenis' => 'Tarik']),
            ];
        })->values()->all();

        $dash = [
            'kartu' => $kartu,
            'bulan' => $bulan,
            'program' => array_map(fn ($p) => ['nama' => $p, 'singkat' => $singkat[$p] ?? $p, 'warna' => Format::warnaProgram($p)], $programs),
            'flowSetor' => array_values($flowSetor),
            'flowTarik' => array_values($flowTarik),
            'totSetor' => $totSetor,
            'totTarik' => $totTarik,
            'spark' => $spark,
            'gauge' => ['setor' => $totalSetoran, 'tarik' => $totalPenarikan],
        ];

        return view('dashboard', [
            'dash' => $dash,
            'kpi' => $kpi,
            'totalNasabah' => $semuaNasabah->count(),
            'totalSaldo' => $totalSaldo,
            'jumlahHariIni' => $jumlahHariIni,
            'netMingguIni' => $netMingguIni,
            'peringkat' => $peringkat,
            'kartu' => $kartu,
            'batas' => Pengaturan::batasKartu(),
            'terbaru' => TransaksiTabungan::with('nasabah')->latest('tanggal')->latest('id')->take(5)->get(),
        ]);
    }

    private function pct(float $sekarang, float $sebelum): ?float
    {
        return $sebelum > 0 ? round(($sekarang - $sebelum) / $sebelum * 100, 1) : null;
    }
}
