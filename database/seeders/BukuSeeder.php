<?php

namespace Database\Seeders;

use App\Models\Buku;
use Illuminate\Database\Seeder;

/**
 * 20 buku contoh beserta eksemplar fisiknya.
 *
 * CATATAN: ini data contoh untuk pengembangan. Detail terbitan (penerbit, tahun)
 * hanya ilustrasi dan belum dicek ke sumber resmi; ISBN sengaja dikosongkan.
 * Lengkapi atau ganti dengan data koleksi yang sebenarnya.
 */
class BukuSeeder extends Seeder
{
    public function run(): void
    {
        // [judul, pengarang, penerbit, tahun, kategori, kode rak, jumlah eksemplar, sinopsis]
        $daftar = [
            ['Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, 'Fiksi', 'FIK-01', 4,
                'Kisah sepuluh anak Belitung yang berjuang bersekolah di tengah keterbatasan.'],
            ['Bumi Manusia', 'Pramoedya Ananta Toer', 'Lentera Dipantara', 2005, 'Fiksi', 'FIK-01', 3,
                'Perjalanan Minke, pemuda pribumi terpelajar, pada masa kolonial Hindia Belanda.'],
            ['Negeri 5 Menara', 'Ahmad Fuadi', 'Gramedia Pustaka Utama', 2009, 'Fiksi', 'FIK-02', 2,
                'Persahabatan enam santri dan mimpi mereka menjelajah dunia.'],
            ['Perahu Kertas', 'Dee Lestari', 'Bentang Pustaka', 2009, 'Fiksi', 'FIK-02', 2,
                'Kisah Kugy dan Keenan yang mengejar mimpi sebagai penulis dongeng dan pelukis.'],
            ['Ronggeng Dukuh Paruk', 'Ahmad Tohari', 'Gramedia Pustaka Utama', 1982, 'Fiksi', 'FIK-03', 2,
                'Kehidupan Srintil, penari ronggeng di sebuah dukuh kecil di Banyumas.'],
            ['Cantik Itu Luka', 'Eka Kurniawan', 'Gramedia Pustaka Utama', 2004, 'Fiksi', 'FIK-03', 2,
                'Riwayat keluarga Dewi Ayu yang berkelindan dengan sejarah Indonesia.'],
            ['Laut Bercerita', 'Leila S. Chudori', 'Kepustakaan Populer Gramedia', 2017, 'Fiksi', 'FIK-04', 1,
                'Kisah para aktivis mahasiswa yang hilang dan keluarga yang menanti mereka.'],
            ['Hujan', 'Tere Liye', 'Gramedia Pustaka Utama', 2016, 'Fiksi', 'FIK-04', 3,
                'Kisah Lail dan Esok tentang persahabatan, cinta, dan melupakan.'],
            ['Dunia Sophie', 'Jostein Gaarder', 'Mizan', 1996, 'Fiksi', 'FIK-05', 2,
                'Novel pengantar sejarah filsafat lewat surat-surat misterius untuk Sophie.'],
            ['Sapiens: Riwayat Singkat Umat Manusia', 'Yuval Noah Harari', 'Kepustakaan Populer Gramedia', 2017, 'Sejarah', 'SEJ-01', 3,
                'Tinjauan sejarah manusia dari zaman batu sampai era modern.'],
            ['Sejarah Indonesia Modern 1200-2008', 'M.C. Ricklefs', 'Serambi', 2008, 'Sejarah', 'SEJ-01', 2,
                'Sejarah Indonesia sejak kedatangan Islam hingga masa reformasi.'],
            ['Nusantara: Sejarah Indonesia', 'Bernard H.M. Vlekke', 'Kepustakaan Populer Gramedia', 2008, 'Sejarah', 'SEJ-02', 1,
                'Uraian sejarah kepulauan Nusantara sampai awal abad ke-20.'],
            ['Kosmos', 'Carl Sagan', 'Kepustakaan Populer Gramedia', 2016, 'Sains & Teknologi', 'SNS-01', 2,
                'Penjelajahan alam semesta dan tempat manusia di dalamnya.'],
            ['Clean Code', 'Robert C. Martin', 'Prentice Hall', 2008, 'Sains & Teknologi', 'SNS-02', 2,
                'Panduan menulis kode program yang rapi dan mudah dipelihara.'],
            ['Designing Data-Intensive Applications', 'Martin Kleppmann', "O'Reilly Media", 2017, 'Sains & Teknologi', 'SNS-02', 2,
                'Prinsip merancang sistem data yang andal, skalabel, dan mudah dipelihara.'],
            ['Rekayasa Perangkat Lunak', 'Ian Sommerville', 'Erlangga', 2003, 'Sains & Teknologi', 'SNS-03', 3,
                'Buku teks proses, metode, dan praktik rekayasa perangkat lunak.'],
            ['Atomic Habits', 'James Clear', 'Gramedia Pustaka Utama', 2019, 'Pengembangan Diri', 'PGD-01', 3,
                'Cara membangun kebiasaan baik lewat perubahan-perubahan kecil.'],
            ['Filosofi Teras', 'Henry Manampiring', 'Penerbit Buku Kompas', 2018, 'Pengembangan Diri', 'PGD-01', 2,
                'Pengantar filsafat Stoa untuk menghadapi kecemasan sehari-hari.'],
            ['Sebuah Seni untuk Bersikap Bodo Amat', 'Mark Manson', 'Grasindo', 2018, 'Pengembangan Diri', 'PGD-02', 2,
                'Pendekatan blak-blakan untuk memilih hal yang benar-benar penting.'],
            ['Pangeran Cilik', 'Antoine de Saint-Exupery', 'Gramedia Pustaka Utama', 2003, 'Anak', 'ANK-01', 2,
                'Dongeng tentang pangeran kecil dari planet lain dan arti persahabatan.'],
        ];

        foreach ($daftar as [$judul, $pengarang, $penerbit, $tahun, $kategori, $rak, $jumlah, $sinopsis]) {
            $buku = Buku::create([
                'judul' => $judul,
                'pengarang' => $pengarang,
                'penerbit' => $penerbit,
                'tahun_terbit' => $tahun,
                'isbn' => null,
                'kategori' => $kategori,
                'lokasi_rak' => $rak,
                'bahasa' => 'Indonesia',
                'sinopsis' => $sinopsis,
            ]);

            // Barcode: BK-<id buku 3 digit>-<nomor eksemplar 2 digit>, contoh BK-007-01
            for ($n = 1; $n <= $jumlah; $n++) {
                $buku->eksemplar()->create([
                    'kode_barcode' => sprintf('BK-%03d-%02d', $buku->id_buku, $n),
                    'kondisi' => 'baik',
                    'status' => 'tersedia',
                    'lokasi_rak' => $rak,
                ]);
            }
        }
    }
}
