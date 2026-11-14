<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Transaksi peminjaman (SRS Construct 6).
 * Revisi: anggota mengajukan secara online lalu diverifikasi petugas, sehingga
 * id_petugas, tgl_pinjam, dan tgl_jatuh_tempo baru terisi saat pengajuan disetujui.
 * Waktu pengajuan memakai created_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id('id_peminjaman');
            $table->foreignId('id_anggota')->constrained('anggota', 'id_anggota');
            $table->foreignId('id_petugas')->nullable()->constrained('petugas_perpustakaan', 'id_petugas')->nullOnDelete();
            $table->date('tgl_pinjam')->nullable();
            $table->date('tgl_jatuh_tempo')->nullable();
            $table->enum('status_pinjam', ['diajukan', 'disetujui', 'ditolak', 'dipinjam', 'dikembalikan', 'terlambat'])->default('diajukan');
            $table->dateTime('tgl_verifikasi')->nullable();
            $table->string('alasan_penolakan', 255)->nullable();
            $table->timestamps();

            $table->index('status_pinjam');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};
