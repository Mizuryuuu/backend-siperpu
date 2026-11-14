<?php

namespace Database\Seeders;

use App\Models\JenisDenda;
use Illuminate\Database\Seeder;

/**
 * Tarif denda yang sudah disepakati kelompok.
 * Ubah angka di sini (lalu seed ulang) jika kebijakan berubah.
 */
class JenisDendaSeeder extends Seeder
{
    public function run(): void
    {
        $jenis = [
            [
                'nama_jenis' => JenisDenda::TERLAMBAT,
                'tipe_hitung' => 'per_hari',
                'tarif' => 5000,
                'keterangan' => 'Dihitung per hari keterlambatan sejak tanggal jatuh tempo.',
            ],
            [
                'nama_jenis' => JenisDenda::RUSAK,
                'tipe_hitung' => 'tetap',
                'tarif' => 25000,
                'keterangan' => 'Nominal tetap per buku yang dikembalikan dalam kondisi rusak.',
            ],
            [
                'nama_jenis' => JenisDenda::HILANG,
                'tipe_hitung' => 'tetap',
                'tarif' => 100000,
                'keterangan' => 'Nominal tetap per buku yang hilang.',
            ],
        ];

        foreach ($jenis as $j) {
            JenisDenda::updateOrCreate(['nama_jenis' => $j['nama_jenis']], $j);
        }
    }
}
