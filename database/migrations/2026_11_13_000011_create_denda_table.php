<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Denda anggota (SRS Construct 9).
 * Revisi: tambah metode_bayar dan uang_diterima (kembalian = uang_diterima - total_denda).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('denda', function (Blueprint $table) {
            $table->id('id_denda');
            $table->foreignId('id_anggota')->constrained('anggota', 'id_anggota');
            $table->foreignId('id_petugas')->constrained('petugas_perpustakaan', 'id_petugas');
            $table->date('tgl_denda');
            $table->decimal('total_denda', 10, 2);
            $table->enum('status_bayar', ['belum', 'lunas'])->default('belum');
            $table->date('tgl_bayar')->nullable();
            $table->enum('metode_bayar', ['tunai', 'qris', 'va'])->nullable();
            $table->decimal('uang_diterima', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('denda');
    }
};
