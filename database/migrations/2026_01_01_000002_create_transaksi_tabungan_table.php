<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_tabungan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_nasabah')->constrained('nasabah')->restrictOnDelete();
            $table->enum('jenis_transaksi', ['Setor', 'Tarik']);
            $table->unsignedInteger('nominal');
            $table->date('tanggal');
            $table->string('petugas', 100);
            $table->timestamps();

            $table->index(['id_nasabah', 'jenis_transaksi']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_tabungan');
    }
};
