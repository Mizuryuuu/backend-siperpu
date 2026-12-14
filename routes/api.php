<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BukuController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DendaController;
use App\Http\Controllers\Api\KelolaAnggotaController;
use App\Http\Controllers\Api\KelolaBukuController;
use App\Http\Controllers\Api\KelolaPetugasController;
use App\Http\Controllers\Api\LaporanController;
use App\Http\Controllers\Api\NotifikasiController;
use App\Http\Controllers\Api\PeminjamanAnggotaController;
use App\Http\Controllers\Api\ProfilController;
use App\Http\Controllers\Api\ReservasiController;
use App\Http\Controllers\Api\SirkulasiController;
use App\Http\Controllers\Api\SumbanganController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API SIPERPU  (semua URL diawali /api)
|--------------------------------------------------------------------------
| Semua 13 proses SRS sudah punya endpoint, ditambah reservasi, eksemplar
| fisik, dan notifikasi di dalam aplikasi. Rute dikelompokkan per role;
| middleware "role:..." menolak (403) pengguna dengan role lain.
*/

// ---------- Tanpa login ----------
Route::post('/register', [AuthController::class, 'register']);   // daftar anggota (SRS Proses 2)
Route::post('/login', [AuthController::class, 'login']);         // email atau username + password -> token

// ---------- Wajib login (semua role) ----------
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);                       // baca data diri (SRS Proses 2)
    Route::put('/profil', [ProfilController::class, 'update']);             // ubah data diri (SRS Proses 2)
    Route::put('/profil/password', [ProfilController::class, 'gantiPassword']);

    // Katalog buku (SRS Proses 4)
    Route::get('/buku', [BukuController::class, 'index']);                  // ?q=&kategori=&tersedia=1&page=
    Route::get('/buku/kategori', [BukuController::class, 'kategori']);
    Route::get('/buku/{buku}', [BukuController::class, 'show'])->whereNumber('buku');

    // Notifikasi di dalam aplikasi
    Route::get('/notifikasi', [NotifikasiController::class, 'index']);      // ?belum_dibaca=1
    Route::patch('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua']);
    Route::patch('/notifikasi/{id}/baca', [NotifikasiController::class, 'baca']);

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

        // Kelola anggota (SRS Proses 3)
        Route::get('/anggota', [KelolaAnggotaController::class, 'index']);                 // ?q=&status=aktif|tidak_aktif
        Route::post('/anggota', [KelolaAnggotaController::class, 'store']);
        Route::get('/anggota/{anggota}', [KelolaAnggotaController::class, 'show'])->whereNumber('anggota');   // + riwayat pinjam & denda
        Route::put('/anggota/{anggota}', [KelolaAnggotaController::class, 'update'])->whereNumber('anggota');

        // Kelola buku dan eksemplar (SRS Proses 10)
        Route::post('/buku', [KelolaBukuController::class, 'store']);                      // + jumlah_eksemplar
        Route::put('/buku/{buku}', [KelolaBukuController::class, 'update'])->whereNumber('buku');
        Route::delete('/buku/{buku}', [KelolaBukuController::class, 'destroy'])->whereNumber('buku');
        Route::post('/buku/{buku}/eksemplar', [KelolaBukuController::class, 'tambahEksemplar'])->whereNumber('buku'); // {jumlah}
        Route::put('/eksemplar/{eksemplar}', [KelolaBukuController::class, 'updateEksemplar'])->whereNumber('eksemplar');
        Route::delete('/eksemplar/{eksemplar}', [KelolaBukuController::class, 'destroyEksemplar'])->whereNumber('eksemplar');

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

        // Laporan (SRS Proses 12)
        Route::get('/laporan', [LaporanController::class, 'index']);                       // ?jenis=&dari=&sampai=
        Route::post('/laporan', [LaporanController::class, 'store']);                      // {jenis_laporan, periode_awal, periode_akhir}
        Route::get('/laporan/{laporan}', [LaporanController::class, 'show'])->whereNumber('laporan');
    });

    // ---------- Khusus KEPALA PERPUSTAKAAN ----------
    Route::middleware('role:kepala')->prefix('kepala')->group(function () {
        Route::get('/ringkasan', [DashboardController::class, 'kepala']);

        // Kelola data petugas dan hak akses (SRS Proses 1)
        Route::get('/petugas', [KelolaPetugasController::class, 'index']);                 // ?q=
        Route::post('/petugas', [KelolaPetugasController::class, 'store']);
        Route::get('/petugas/{petugas}', [KelolaPetugasController::class, 'show'])->whereNumber('petugas');
        Route::put('/petugas/{petugas}', [KelolaPetugasController::class, 'update'])->whereNumber('petugas');
        Route::delete('/petugas/{petugas}', [KelolaPetugasController::class, 'destroy'])->whereNumber('petugas');

        // Membaca laporan (SRS Proses 13)
        Route::post('/laporan', [LaporanController::class, 'store']);
        Route::get('/laporan', [LaporanController::class, 'index']);                       // ?jenis=&dari=&sampai=
        Route::get('/laporan/{laporan}', [LaporanController::class, 'show'])->whereNumber('laporan');
        Route::get('/laporan/{laporan}/pdf', [LaporanController::class, 'pdf'])->whereNumber('laporan');
    });
});
