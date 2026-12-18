<?php

namespace App\Http\Controllers;

use App\Models\TransaksiTabungan;
use App\Support\Format;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $saring = $this->saring($request);
        $semua = $this->query($saring)->get();

        $totalSetor = (int) $semua->where('jenis_transaksi', 'Setor')->sum('nominal');
        $totalTarik = (int) $semua->where('jenis_transaksi', 'Tarik')->sum('nominal');

        $rekap = $semua
            ->groupBy(fn ($t) => Format::program($t->nasabah->jurusan))
            ->map(fn ($g) => [
                'jumlah' => $g->count(),
                'setor' => (int) $g->where('jenis_transaksi', 'Setor')->sum('nominal'),
                'tarik' => (int) $g->where('jenis_transaksi', 'Tarik')->sum('nominal'),
            ])
            ->sortKeys();

        return view('laporan.index', [
            'f' => $saring,
            'semua' => $semua,
            'totalSetor' => $totalSetor,
            'totalTarik' => $totalTarik,
            'rekap' => $rekap,
        ]);
    }

    public function export(Request $request)
    {
        $baris = $this->query($this->saring($request))->get()->map(fn ($t) => [
            Format::kodeTrx($t->id),
            $t->tanggal->format('d/m/Y'),
            $t->nasabah->no_rekening,
            $t->nasabah->nama_siswa,
            $t->nasabah->kelas,
            $t->nasabah->jurusan,
            $t->jenis_transaksi,
            $t->nominal,
            $t->petugas,
        ]);

        return Format::csv(
            'laporan-tabungan-' . now()->format('Ymd') . '.csv',
            ['No. Transaksi', 'Tanggal', 'No. Rekening', 'Nama Siswa', 'Kelas', 'Jurusan', 'Jenis', 'Nominal', 'Petugas'],
            $baris
        );
    }

    private function saring(Request $request): array
    {
        $request->validate(['dari' => 'nullable|date', 'sampai' => 'nullable|date']);

        return [
            'dari' => $request->input('dari', now()->startOfMonth()->toDateString()),
            'sampai' => $request->input('sampai', now()->toDateString()),
            'jurusan' => $request->input('jurusan'),
            'kelas' => $request->input('kelas'),
            'jenis' => $request->input('jenis'),
        ];
    }

    private function query(array $f)
    {
        return TransaksiTabungan::with('nasabah')
            ->when($f['dari'], fn ($q, $d) => $q->whereDate('tanggal', '>=', $d))
            ->when($f['sampai'], fn ($q, $d) => $q->whereDate('tanggal', '<=', $d))
            ->when($f['jenis'], fn ($q, $j) => $q->where('jenis_transaksi', $j))
            ->whereHas('nasabah', function ($n) use ($f) {
                $n->filterJurusan($f['jurusan']);
                if ($f['kelas']) {
                    $n->where('kelas', $f['kelas']);
                }
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id');
    }
}
