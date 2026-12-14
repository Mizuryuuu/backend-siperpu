<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Koneksi basis data
    |--------------------------------------------------------------------------
    |
    | SIPERPU hanya memakai MySQL / MariaDB (XAMPP). Nilainya diambil dari
    | file .env: DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD.
    |
    */

    'default' => env('DB_CONNECTION', 'mysql'),

    'connections' => [

        'mysql' => [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'siperpu'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Tabel pencatat migrasi
    |--------------------------------------------------------------------------
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

];
