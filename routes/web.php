<?php

use Illuminate\Support\Facades\Route;

// Backend ini hanya menyediakan REST API (lihat routes/api.php).
// Tampilan web ada di folder frontend/ (React).
Route::get('/', fn () => response()->json([
    'aplikasi' => 'SIPERPU API',
    'status' => 'berjalan',
    'dokumentasi' => 'Lihat README.md dan routes/api.php',
]));
