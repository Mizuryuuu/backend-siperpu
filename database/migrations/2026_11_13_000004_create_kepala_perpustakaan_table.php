<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Subtipe pengguna: kepala perpustakaan (SRS Construct 4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kepala_perpustakaan', function (Blueprint $table) {
            $table->id('id_kepala');
            $table->foreignId('id_pengguna')->unique()->constrained('pengguna', 'id_pengguna')->cascadeOnDelete();
            $table->string('nip', 20)->unique();
            $table->date('periode_mulai');
            $table->date('periode_selesai')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kepala_perpustakaan');
    }
};
