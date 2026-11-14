<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Subtipe pengguna: petugas perpustakaan (SRS Construct 3).
 * Revisi: PK numerik id_petugas, nip tetap ada sebagai kolom unik.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('petugas_perpustakaan', function (Blueprint $table) {
            $table->id('id_petugas');
            $table->foreignId('id_pengguna')->unique()->constrained('pengguna', 'id_pengguna')->cascadeOnDelete();
            $table->string('nip', 20)->unique();
            $table->string('jabatan', 50);
            $table->date('tgl_bergabung');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('petugas_perpustakaan');
    }
};
