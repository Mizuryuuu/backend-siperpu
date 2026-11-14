<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Subtipe pengguna: anggota perpustakaan (SRS Construct 2).
 * Revisi: PK numerik id_anggota, no_anggota tetap ada sebagai kolom unik.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggota', function (Blueprint $table) {
            $table->id('id_anggota');
            $table->foreignId('id_pengguna')->unique()->constrained('pengguna', 'id_pengguna')->cascadeOnDelete();
            $table->string('no_anggota', 20)->unique();
            $table->date('tgl_daftar');
            $table->enum('status_anggota', ['aktif', 'tidak_aktif'])->default('aktif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggota');
    }
};
