<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BukuController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DendaController;
use App\Http\Controllers\Api\KelolaBukuController;
use App\Http\Controllers\Api\PeminjamanAnggotaController;
use App\Http\Controllers\Api\ReservasiController;
use App\Http\Controllers\Api\SirkulasiController;
use App\Http\Controllers\Api\SumbanganController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API SIPERPU  (semua URL diawali /api)
|--------------------------------------------------------------------------
| Yang sudah jadi: autentikasi, katalog buku, ringkasan dashboard, sirkulasi, denda, reservasi, kelola buku, dan sumbangan.
| Modul lain ditandai "BELUM" beserta usulan endpoint-nya, supaya bisa
| dibagi ke anggota kelompok.
*/

// ---------- Tanpa login ----------
Route::post('/register', [AuthController::class, 'register']);   // daftar anggota (SRS Proses 2)
Route::post('/login', [AuthController::class, 'login']);

// ---------- Wajib login (semua role) ----------
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Katalog buku (SRS Proses 4)
    Route::get('/buku', [BukuController::class, 'index']);
    Route::get('/buku/kategori', [BukuController::class, 'kategori']);
    Route::get('/buku/{buku}', [BukuController::class, 'show'])->whereNumber('buku');

    // BELUM - Notifikasi di dalam aplikasi
    //   GET   /notifikasi               daftar notifikasi milik pengguna
    //   PATCH /notifikasi/{id}/baca     tandai sudah dibaca

    // ---------- Khusus ANGGOTA ----------
    Route::middleware('role:anggota')->prefix('anggota')->group(function () {
        Route::get('/ringkasan', [DashboardController::class, 'anggota']);

        // Peminjaman (SRS Proses 5): anggota mengajukan, petugas memverifikasi
        Route::get('/peminjaman', [PeminjamanAnggotaController::class, 'index']);    // pinjaman saya (?riwayat=0|1)
        Route::post('/peminjaman', [PeminjamanAnggotaController::class, 'store']);   // ajukan pinjam {id_buku}

        // Reservasi (saat stok habis)
        Route::get('/reservasi', [ReservasiController::class, 'milikAnggota']);
        Route::post('/reservasi', [ReservasiController::class, 'store']);            // {id_buku}
        // Denda (SRS Proses 6)
        Route::get('/denda', [DendaController::class, 'milikAnggota']);
        // Sumbangan buku (SRS Proses 11)
        Route::get('/sumbangan', [SumbanganController::class, 'milikAnggota']);
        Route::post('/sumbangan', [SumbanganController::class, 'ajukan']);           // {judul, pengarang, jumlah}
    });

    // ---------- Khusus PETUGAS ----------
    Route::middleware('role:petugas')->prefix('petugas')->group(function () {
        Route::get('/ringkasan', [DashboardController::class, 'petugas']);

        // Kelola buku dan eksemplar (SRS Proses 10)
        Route::post('/buku', [KelolaBukuController::class, 'store']);                      // + jumlah_eksemplar
        Route::put('/buku/{buku}', [KelolaBukuController::class, 'update'])->whereNumber('buku');
        Route::delete('/buku/{buku}', [KelolaBukuController::class, 'destroy'])->whereNumber('buku');
        Route::post('/buku/{buku}/eksemplar', [KelolaBukuController::class, 'tambahEksemplar'])->whereNumber('buku'); // {jumlah}
        Route::put('/eksemplar/{eksemplar}', [KelolaBukuController::class, 'updateEksemplar'])->whereNumber('eksemplar');
        Route::delete('/eksemplar/{eksemplar}', [KelolaBukuController::class, 'destroyEksemplar'])->whereNumber('eksemplar');
        // BELUM - Kelola anggota (SRS Proses 3)
        //   GET/POST/PUT /petugas/anggota
        // Sirkulasi (SRS Proses 5, 8, 9)
        Route::get('/sirkulasi/acuan', [SirkulasiController::class, 'acuan']);             // pilihan lama pinjam, kuota, tarif denda
        Route::get('/sirkulasi/anggota', [SirkulasiController::class, 'cariAnggota']);     // ?q= nama / nomor anggota
        Route::get('/sirkulasi/eksemplar', [SirkulasiController::class, 'cariEksemplar']); // ?q= barcode / judul (yang tersedia)
        Route::get('/peminjaman', [SirkulasiController::class, 'index']);                  // ?status=&q=
        Route::post('/peminjaman', [SirkulasiController::class, 'store']);                 // peminjaman langsung di meja
        Route::post('/peminjaman/{id}/setujui', [SirkulasiController::class, 'setujui'])->whereNumber('id');
        Route::post('/peminjaman/{id}/tolak', [SirkulasiController::class, 'tolak'])->whereNumber('id');
        Route::post('/peminjaman/{id}/kembalikan', [SirkulasiController::class, 'kembalikan'])->whereNumber('id');

        // Denda (SRS Proses 6, 7)
        Route::get('/denda', [DendaController::class, 'index']);                           // ?status=belum|lunas&q=
        Route::post('/denda/{id}/bayar', [DendaController::class, 'bayar'])->whereNumber('id'); // {metode_bayar, uang_diterima}
        // Reservasi
        Route::get('/reservasi', [ReservasiController::class, 'index']);                   // ?status=aktif|...|semua&q=
        Route::post('/reservasi/{id}/selesai', [ReservasiController::class, 'selesai'])->whereNumber('id'); // buku diambil -> jadi peminjaman
        // Sumbangan (SRS Proses 11)
        Route::get('/sumbangan', [SumbanganController::class, 'index']);                   // ?status=&q=
        Route::post('/sumbangan', [SumbanganController::class, 'store']);                  // sumbangan offline
        Route::post('/sumbangan/{id}/setujui', [SumbanganController::class, 'setujui'])->whereNumber('id'); // {id_buku} atau data buku baru
        Route::post('/sumbangan/{id}/tolak', [SumbanganController::class, 'tolak'])->whereNumber('id');
        // BELUM - Laporan (SRS Proses 12)
        //   GET/POST /petugas/laporan
    });

    // ---------- Khusus KEPALA PERPUSTAKAAN ----------
    Route::middleware('role:kepala')->prefix('kepala')->group(function () {
        Route::get('/ringkasan', [DashboardController::class, 'kepala']);

        // BELUM - Kelola data petugas dan hak akses (SRS Proses 1)
        //   GET/POST/PUT/DELETE /kepala/petugas
        // BELUM - Membaca laporan (SRS Proses 13)
        //   GET /kepala/laporan
    });
});
