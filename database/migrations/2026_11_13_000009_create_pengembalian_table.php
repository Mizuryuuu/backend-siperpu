<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Transaksi pengembalian (SRS Construct 8).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengembalian', function (Blueprint $table) {
            $table->id('id_pengembalian');
            $table->foreignId('id_peminjaman')->unique()->constrained('peminjaman', 'id_peminjaman');
            $table->foreignId('id_petugas')->constrained('petugas_perpustakaan', 'id_petugas');
            $table->date('tgl_kembali');
            $table->string('kondisi_buku', 50);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengembalian');
    }
};
