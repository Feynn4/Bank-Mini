<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengaturanController extends Controller
{
    public function index()
    {
        return view('pengaturan.index', [
            'batas' => Pengaturan::batasKartu(),
            'bawaan' => Pengaturan::BAWAAN,
            'petugas' => Pengaturan::petugasBertugas(),
            'akun' => DB::table('users')->orderBy('role')->get(['name', 'email', 'role']),
        ]);
    }

    /** Admin mengganti nama petugas yang bertugas (otomatis dipakai akun Pengguna). */
    public function petugas(Request $request)
    {
        $data = $request->validate(['petugas' => ['required', 'string', 'max:100']], [
            'petugas.required' => 'Nama petugas tidak boleh kosong.',
        ]);

        Pengaturan::setPetugasBertugas($data['petugas']);

        return back()->with('success', 'Petugas bertugas sekarang: ' . trim($data['petugas']) . '. Akun Pengguna ikut memakai nama ini.');
    }

    public function update(Request $request)
    {
        if ($request->has('reset')) {
            Pengaturan::whereIn('kunci', array_keys(Pengaturan::BAWAAN))->delete();

            return redirect()->route('pengaturan.index')->with('success', 'Batas level kartu dikembalikan ke bawaan.');
        }

        // Input bisa berformat "100.000"
        foreach (['batas_emerald', 'batas_gold', 'batas_platinum'] as $kunci) {
            $request->merge([$kunci => preg_replace('/\D/', '', (string) $request->input($kunci))]);
        }

        $data = $request->validate([
            'batas_emerald' => ['required', 'integer', 'min:1'],
            'batas_gold' => ['required', 'integer', 'gt:batas_emerald'],
            'batas_platinum' => ['required', 'integer', 'gt:batas_gold'],
        ], [
            'batas_gold.gt' => 'Batas Gold harus lebih besar dari batas Emerald.',
            'batas_platinum.gt' => 'Batas Platinum harus lebih besar dari batas Gold.',
        ]);

        foreach ($data as $kunci => $nilai) {
            Pengaturan::updateOrCreate(['kunci' => $kunci], ['nilai' => (string) $nilai]);
        }

        return redirect()->route('pengaturan.index')->with('success', 'Batas level kartu disimpan.');
    }
}
