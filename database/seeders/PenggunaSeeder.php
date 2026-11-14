<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use Illuminate\Database\Seeder;

/**
 * Akun contoh untuk mencoba tiap role. Kata sandi semua akun: password
 */
class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        // ----- Kepala Perpustakaan -----
        $kepala = Pengguna::create([
            'nama' => 'Bambang Hartono',
            'jenis_kelamin' => 'L',
            'alamat' => 'Jl. Merdeka No. 10, Bandung',
            'no_telp' => '081200000001',
            'email' => 'kepala@siperpu.test',
            'username' => 'kepala',
            'password' => 'password',
            'role' => Pengguna::ROLE_KEPALA,
        ]);
        $kepala->kepala()->create([
            'nip' => 'KP-0001',
            'periode_mulai' => '2025-01-01',
            'periode_selesai' => null,
        ]);

        // ----- Petugas Perpustakaan -----
        $petugas = Pengguna::create([
            'nama' => 'Siti Rahayu',
            'jenis_kelamin' => 'P',
            'alamat' => 'Jl. Cihampelas No. 21, Bandung',
            'no_telp' => '081200000002',
            'email' => 'petugas@siperpu.test',
            'username' => 'petugas',
            'password' => 'password',
            'role' => Pengguna::ROLE_PETUGAS,
        ]);
        $petugas->petugas()->create([
            'nip' => 'PT-0001',
            'jabatan' => 'Petugas Sirkulasi',
            'tgl_bergabung' => '2025-02-01',
        ]);

        // ----- Anggota -----
        $anggota = [
            ['Ahmad Fauzi', 'L', 'Jl. Dago No. 5, Bandung', '081200000003', 'anggota@siperpu.test', 'anggota'],
            ['Rina Anggraini', 'P', 'Jl. Buah Batu No. 77, Bandung', '081200000004', 'rina@siperpu.test', 'rina'],
            ['Budi Santoso', 'L', 'Jl. Sukajadi No. 12, Bandung', '081200000005', 'budi@siperpu.test', 'budi'],
        ];

        foreach ($anggota as $i => [$nama, $jk, $alamat, $telp, $email, $username]) {
            $p = Pengguna::create([
                'nama' => $nama,
                'jenis_kelamin' => $jk,
                'alamat' => $alamat,
                'no_telp' => $telp,
                'email' => $email,
                'username' => $username,
                'password' => 'password',
                'role' => Pengguna::ROLE_ANGGOTA,
            ]);
            $p->anggota()->create([
                'no_anggota' => 'AG-2026-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'tgl_daftar' => '2026-01-15',
                'status_anggota' => 'aktif',
            ]);
        }
    }
}
