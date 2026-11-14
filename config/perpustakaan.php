<?php

/*
|--------------------------------------------------------------------------
| Aturan bisnis perpustakaan
|--------------------------------------------------------------------------
| Semua angka kebijakan dikumpulkan di sini supaya tidak tersebar di kode.
| Tarif denda TIDAK di sini, tetapi di tabel jenis_denda (lihat JenisDendaSeeder).
*/

return [

    // Lama pinjam standar (hari kalender).
    'lama_pinjam_hari' => (int) env('LAMA_PINJAM_HARI', 14),

    // Pilihan durasi yang boleh dipilih petugas saat memproses peminjaman.
    'pilihan_lama_pinjam' => [7, 14, 21],

    // Jumlah maksimal buku yang boleh dipinjam satu anggota pada saat bersamaan
    // (termasuk yang masih berstatus diajukan/disetujui).
    'kuota_pinjam' => (int) env('KUOTA_PINJAM', 5),

    // Lama buku ditahan untuk reservasi yang sudah siap diambil (jam).
    'masa_tahan_reservasi_jam' => (int) env('MASA_TAHAN_RESERVASI_JAM', 48),

];
