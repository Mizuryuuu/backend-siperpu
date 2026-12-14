<?php

/*
| Pesan validasi berbahasa Indonesia untuk aturan yang dipakai aplikasi.
| Aturan yang tidak ada di sini otomatis memakai pesan bawaan Laravel (Inggris).
| Tambahkan baris baru di sini saat memakai aturan validasi lain.
*/

return [

    'array' => ':attribute harus berupa daftar.',
    'distinct' => ':attribute tidak boleh berulang.',
    'exists' => ':attribute yang dipilih tidak ditemukan.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'numeric' => ':attribute harus berupa angka.',
    'required_if' => ':attribute wajib diisi.',
    'url' => ':attribute harus berupa alamat URL yang valid.',
    'after_or_equal' => ':attribute harus tanggal yang sama atau setelah :date.',
    'date' => ':attribute harus berupa tanggal yang valid.',
    'alpha_dash' => ':attribute hanya boleh berisi huruf, angka, strip, dan garis bawah.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'in' => ':attribute yang dipilih tidak valid.',
    'max' => [
        'array' => ':attribute maksimal :max butir.',
        'numeric' => ':attribute maksimal :max.',
        'string' => ':attribute maksimal :max karakter.',
    ],
    'min' => [
        'array' => ':attribute minimal :min butir.',
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
    ],
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah terdaftar.',

    'attributes' => [
        'nama' => 'Nama',
        'jenis_kelamin' => 'Jenis kelamin',
        'alamat' => 'Alamat',
        'no_telp' => 'Nomor telepon',
        'email' => 'Email',
        'username' => 'Username',
        'password' => 'Kata sandi',
        'login' => 'Email atau username',
    ],

];
