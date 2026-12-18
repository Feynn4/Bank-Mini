<?php

namespace App\Http\Controllers;

use App\Models\Nasabah;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NasabahController extends Controller
{
    public function index(Request $request)
    {
        $query = Nasabah::withSaldo()
            ->withCount('transaksi')
            ->filterJurusan($request->jurusan)
            ->when($request->kelas, fn ($q, $k) => $q->where('kelas', $k))
            ->cari($request->q);

        $saldoSql = '(COALESCE(total_setor, 0) - COALESCE(total_tarik, 0))';
        match ($request->sort) {
            'nama' => $query->orderBy('nama_siswa'),
            'saldo_tinggi' => $query->orderByRaw("$saldoSql DESC"),
            'saldo_rendah' => $query->orderByRaw("$saldoSql ASC"),
            default => $query->orderByDesc('id'),
        };

        $nasabah = $query->paginate(10)->withQueryString();
        $saldoMaks = max(1, (int) $nasabah->getCollection()->max('saldo'));

        return view('nasabah.index', compact('nasabah', 'saldoMaks'));
    }

    /** Pencarian cepat untuk autocomplete di form transaksi. */
    public function cari(Request $request)
    {
        $kw = trim((string) $request->q);

        $data = Nasabah::withSaldo()
            ->cari($kw)
            ->orderBy('nama_siswa')
            ->limit(8)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'nama_siswa' => $n->nama_siswa,
                'no_rekening' => $n->no_rekening,
                'rekening' => Format::rekening($n->no_rekening),
                'kelas' => $n->kelas,
                'jurusan' => $n->jurusan,
                'warna' => Format::warnaProgram($n->jurusan),
                'saldo' => $n->saldo,
                'hue' => Format::hue($n->nama_siswa),
                'inisial' => Format::inisial($n->nama_siswa),
            ]);

        return response()->json($data);
    }

    public function create()
    {
        return view('nasabah.create');
    }

    public function store(Request $request)
    {
        $nasabah = Nasabah::create($this->validated($request));

        return redirect()->route('nasabah.show', $nasabah)
            ->with('success', 'Nasabah ditambahkan. No. rekening otomatis: ' . Format::rekening($nasabah->no_rekening));
    }

    public function show(Nasabah $nasabah)
    {
        $totalSetor = (int) $nasabah->transaksi()->where('jenis_transaksi', 'Setor')->sum('nominal');
        $totalTarik = (int) $nasabah->transaksi()->where('jenis_transaksi', 'Tarik')->sum('nominal');
        $riwayat = $nasabah->transaksi()->latest('tanggal')->latest('id')->paginate(10);

        // Perkembangan saldo (kumulatif) untuk grafik
        $saldo = 0;
        $grafik = $nasabah->transaksi()->orderBy('tanggal')->orderBy('id')->get()->map(function ($t) use (&$saldo) {
            $saldo += $t->jenis_transaksi === 'Setor' ? $t->nominal : -$t->nominal;

            return ['tgl' => $t->tanggal->format('d/m'), 'saldo' => $saldo];
        })->values();

        return view('nasabah.show', [
            'nasabah' => $nasabah,
            'riwayat' => $riwayat,
            'totalSetor' => $totalSetor,
            'totalTarik' => $totalTarik,
            'saldo' => $totalSetor - $totalTarik,
            'grafik' => $grafik,
        ]);
    }

    public function edit(Nasabah $nasabah)
    {
        return view('nasabah.edit', compact('nasabah'));
    }

    public function update(Request $request, Nasabah $nasabah)
    {
        $nasabah->update($this->validated($request, $nasabah));

        return redirect()->route('nasabah.show', $nasabah)->with('success', 'Data nasabah diperbarui.');
    }

    /** Admin dapat menghapus nasabah; seluruh transaksinya ikut dihapus. */
    public function destroy(Nasabah $nasabah)
    {
        $nama = $nasabah->nama_siswa;
        $jumlah = $nasabah->transaksi()->count();

        DB::transaction(function () use ($nasabah) {
            $nasabah->transaksi()->delete();
            $nasabah->delete();
        });

        return redirect()->route('nasabah.index')->with(
            'success',
            $jumlah ? "Nasabah {$nama} dan {$jumlah} transaksinya dihapus." : "Nasabah {$nama} dihapus."
        );
    }

    public function export(Request $request)
    {
        $baris = Nasabah::withSaldo()
            ->filterJurusan($request->jurusan)
            ->when($request->kelas, fn ($q, $k) => $q->where('kelas', $k))
            ->orderBy('nama_siswa')
            ->get()
            ->map(fn ($n) => [
                $n->no_rekening, $n->nama_siswa, $n->kelas, $n->jurusan,
                (int) $n->total_setor, (int) $n->total_tarik, $n->saldo,
            ]);

        return Format::csv(
            'nasabah-' . now()->format('Ymd') . '.csv',
            ['No. Rekening', 'Nama Siswa', 'Kelas', 'Jurusan', 'Total Setor', 'Total Tarik', 'Saldo'],
            $baris
        );
    }

    private function validated(Request $request, ?Nasabah $nasabah = null): array
    {
        return $request->validate([
            'nama_siswa' => ['required', 'string', 'max:100'],
            'kelas' => ['required', Rule::in(Nasabah::KELAS)],
            'jurusan' => ['required', Rule::in(Nasabah::semuaJurusan())],
        ]);
    }
}
