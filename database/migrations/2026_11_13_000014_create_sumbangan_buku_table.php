<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sumbangan buku (SRS Construct 12).
 * Revisi: sumbangan (online maupun offline) harus diverifikasi petugas. id_buku baru
 * terisi setelah disetujui, id_petugas adalah petugas pemverifikasi, dan id_anggota
 * terisi jika sumbangan diajukan anggota lewat akunnya (donatur boleh non-anggota).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sumbangan_buku', function (Blueprint $table) {
            $table->id('id_sumbangan');
            $table->foreignId('id_anggota')->nullable()->constrained('anggota', 'id_anggota')->nullOnDelete();
            $table->foreignId('id_buku')->nullable()->constrained('buku', 'id_buku')->nullOnDelete();
            $table->foreignId('id_petugas')->nullable()->constrained('petugas_perpustakaan', 'id_petugas')->nullOnDelete();
            $table->string('nama_donatur', 100);
            $table->string('judul', 200);
            $table->string('pengarang', 100);
            $table->unsignedInteger('jumlah');
            $table->date('tgl_sumbangan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->dateTime('tgl_verifikasi')->nullable();
            $table->string('alasan_penolakan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sumbangan_buku');
    }
};
