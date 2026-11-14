<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rincian denda per buku dan per jenis denda (SRS Construct 10).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_denda', function (Blueprint $table) {
            $table->id('id_detail_denda');
            $table->foreignId('id_denda')->constrained('denda', 'id_denda')->cascadeOnDelete();
            $table->foreignId('id_jenis_denda')->constrained('jenis_denda', 'id_jenis_denda');
            $table->foreignId('id_buku')->constrained('buku', 'id_buku');
            $table->foreignId('id_pengembalian')->constrained('pengembalian', 'id_pengembalian');
            $table->unsignedInteger('jumlah_hari_terlambat')->default(0);
            $table->decimal('nominal', 10, 2);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_denda');
    }
};
