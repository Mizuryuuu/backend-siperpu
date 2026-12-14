<?php

namespace Database\Seeders;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\EksemplarBuku;
use App\Models\Peminjaman;
use App\Models\Petugas;
use App\Models\Reservasi;
use App\Models\SumbanganBuku;
use Illuminate\Database\Seeder;

/**
 * Beberapa transaksi contoh supaya dashboard dan katalog tidak kosong:
 * satu pinjaman berjalan, satu terlambat, satu pengajuan menunggu,
 * satu reservasi, dan satu sumbangan yang menunggu verifikasi.
 */
class ContohTransaksiSeeder extends Seeder
{
    public function run(): void
    {
        $petugas = Petugas::firstOrFail();
        $ahmad = $this->anggota('anggota');
        $rina = $this->anggota('rina');
        $budi = $this->anggota('budi');

        // 1) Ahmad sedang meminjam Laskar Pelangi (normal)
        $this->pinjam($ahmad, $petugas, 'Laskar Pelangi', Peminjaman::STATUS_DIPINJAM, now()->subDays(3));

        // 2) Budi terlambat mengembalikan Laut Bercerita (satu-satunya eksemplar -> stok habis).
        //    Disimpan sebagai "dipinjam" yang sudah lewat jatuh tempo: sistem sendiri yang
        //    menandainya "terlambat" dan mengirim notifikasi saat daftar pinjaman dibuka.
        $this->pinjam($budi, $petugas, 'Laut Bercerita', Peminjaman::STATUS_DIPINJAM, now()->subDays(20));

        // 3) Rina mengajukan pinjam Atomic Habits, belum diverifikasi petugas
        $eksemplar = $this->eksemplarTersedia('Atomic Habits');
        $pengajuan = Peminjaman::create([
            'id_anggota' => $rina->id_anggota,
            'status_pinjam' => Peminjaman::STATUS_DIAJUKAN,
        ]);
        $pengajuan->eksemplar()->attach($eksemplar->id_eksemplar);
        $eksemplar->update(['status' => EksemplarBuku::STATUS_DITAHAN]);

        // 4) Ahmad mengantre reservasi Laut Bercerita
        Reservasi::create([
            'id_anggota' => $ahmad->id_anggota,
            'id_buku' => Buku::where('judul', 'Laut Bercerita')->firstOrFail()->id_buku,
            'tgl_reservasi' => now()->subDay(),
            'status' => Reservasi::STATUS_MENGANTRE,
        ]);

        // 5) Rina mengajukan sumbangan buku, menunggu verifikasi
        SumbanganBuku::create([
            'id_anggota' => $rina->id_anggota,
            'nama_donatur' => 'Rina Anggraini',
            'judul' => 'Pulang',
            'pengarang' => 'Tere Liye',
            'jumlah' => 2,
            'tgl_sumbangan' => now()->toDateString(),
            'status' => SumbanganBuku::STATUS_MENUNGGU,
        ]);
    }

    private function anggota(string $username): Anggota
    {
        return Anggota::whereHas('pengguna', fn ($q) => $q->where('username', $username))->firstOrFail();
    }

    private function eksemplarTersedia(string $judul): EksemplarBuku
    {
        return EksemplarBuku::where('status', EksemplarBuku::STATUS_TERSEDIA)
            ->whereHas('buku', fn ($q) => $q->where('judul', $judul))
            ->orderBy('id_eksemplar')
            ->firstOrFail();
    }

    private function pinjam(Anggota $anggota, Petugas $petugas, string $judul, string $status, $tglPinjam): void
    {
        $eksemplar = $this->eksemplarTersedia($judul);

        $peminjaman = Peminjaman::create([
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tgl_pinjam' => $tglPinjam->toDateString(),
            'tgl_jatuh_tempo' => $tglPinjam->copy()->addDays(config('perpustakaan.lama_pinjam_hari'))->toDateString(),
            'status_pinjam' => $status,
            'tgl_verifikasi' => $tglPinjam,
        ]);

        $peminjaman->eksemplar()->attach($eksemplar->id_eksemplar);
        $eksemplar->update(['status' => EksemplarBuku::STATUS_DIPINJAM]);
    }
}
