<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master jenis denda: terlambat, rusak, hilang (SRS Construct 11).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_denda', function (Blueprint $table) {
            $table->id('id_jenis_denda');
            $table->string('nama_jenis', 30)->unique();
            $table->enum('tipe_hitung', ['per_hari', 'tetap']);
            $table->decimal('tarif', 10, 2);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_denda');
    }
};
