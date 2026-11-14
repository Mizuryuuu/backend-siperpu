<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Laporan aktivitas perpustakaan (SRS Construct 13).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan', function (Blueprint $table) {
            $table->id('id_laporan');
            $table->foreignId('id_petugas')->constrained('petugas_perpustakaan', 'id_petugas');
            $table->string('jenis_laporan', 50);
            $table->date('periode_awal');
            $table->date('periode_akhir');
            $table->date('tgl_dibuat');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan');
    }
};
