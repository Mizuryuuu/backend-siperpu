<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel baru (tidak ada di SRS): satu baris per eksemplar fisik buku.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eksemplar_buku', function (Blueprint $table) {
            $table->id('id_eksemplar');
            $table->foreignId('id_buku')->constrained('buku', 'id_buku')->cascadeOnDelete();
            $table->string('kode_barcode', 30)->unique();
            $table->enum('kondisi', ['baik', 'rusak_ringan', 'rusak_berat'])->default('baik');
            $table->enum('status', ['tersedia', 'dipinjam', 'ditahan', 'rusak', 'hilang'])->default('tersedia');
            $table->string('lokasi_rak', 30)->nullable();
            $table->timestamps();

            $table->index(['id_buku', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eksemplar_buku');
    }
};
