<?php

use App\Models\Pengguna;

return [

    /*
    |--------------------------------------------------------------------------
    | Autentikasi
    |--------------------------------------------------------------------------
    |
    | API ini memakai token Bearer dari Laravel Sanctum (middleware
    | "auth:sanctum" di routes/api.php). Akun disimpan di tabel "pengguna"
    | lewat model App\Models\Pengguna. Fitur lupa/reset kata sandi tidak dipakai.
    |
    */

    'defaults' => [
        'guard' => 'web',
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => Pengguna::class,
        ],
    ],

];
