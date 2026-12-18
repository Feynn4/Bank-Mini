<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiTabungan extends Model
{
    protected $table = 'transaksi_tabungan';

    protected $fillable = ['id_nasabah', 'jenis_transaksi', 'nominal', 'tanggal', 'petugas'];

    protected $casts = ['tanggal' => 'date', 'nominal' => 'integer'];

    public function nasabah(): BelongsTo
    {
        return $this->belongsTo(Nasabah::class, 'id_nasabah');
    }
}
