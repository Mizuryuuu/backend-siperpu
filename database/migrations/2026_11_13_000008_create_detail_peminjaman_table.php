<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rincian peminjaman (SRS Construct 7).
 * Revisi: id_buku + jumlah diganti id_eksemplar (satu baris per eksemplar).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_peminjaman', function (Blueprint $table) {
            $table->foreignId('id_peminjaman')->constrained('peminjaman', 'id_peminjaman')->cascadeOnDelete();
            $table->foreignId('id_eksemplar')->constrained('eksemplar_buku', 'id_eksemplar');

            $table->primary(['id_peminjaman', 'id_eksemplar']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_peminjaman');
    }
};
