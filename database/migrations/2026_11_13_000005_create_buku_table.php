<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Koleksi buku (SRS Construct 5).
 * Revisi: kolom stok dihapus (dihitung dari eksemplar_buku berstatus tersedia);
 * tambah nomor_panggil, bahasa, jumlah_halaman, cover, sinopsis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buku', function (Blueprint $table) {
            $table->id('id_buku');
            $table->string('judul', 200);
            $table->string('pengarang', 100);
            $table->string('penerbit', 100);
            $table->year('tahun_terbit');
            $table->string('isbn', 20)->nullable();
            $table->string('kategori', 50)->index();
            $table->string('lokasi_rak', 30)->nullable();
            $table->string('nomor_panggil', 30)->nullable();
            $table->string('bahasa', 30)->nullable();
            $table->unsignedSmallInteger('jumlah_halaman')->nullable();
            $table->string('cover')->nullable(); // path atau URL gambar sampul
            $table->text('sinopsis')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buku');
    }
};
