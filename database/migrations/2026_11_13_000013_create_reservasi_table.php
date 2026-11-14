<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel baru (tidak ada di SRS): antrean reservasi saat semua eksemplar dipinjam.
 * id_eksemplar dan batas_ambil terisi ketika ada eksemplar yang ditahan untuk anggota.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservasi', function (Blueprint $table) {
            $table->id('id_reservasi');
            $table->foreignId('id_anggota')->constrained('anggota', 'id_anggota');
            $table->foreignId('id_buku')->constrained('buku', 'id_buku');
            $table->foreignId('id_eksemplar')->nullable()->constrained('eksemplar_buku', 'id_eksemplar')->nullOnDelete();
            $table->dateTime('tgl_reservasi');
            $table->enum('status', ['mengantre', 'siap_diambil', 'selesai', 'kedaluwarsa'])->default('mengantre');
            $table->dateTime('batas_ambil')->nullable();
            $table->timestamps();

            $table->index(['id_buku', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservasi');
    }
};
