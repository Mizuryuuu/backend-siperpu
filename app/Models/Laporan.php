<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Laporan aktivitas perpustakaan (SRS Proses 12 dan 13).
 *
 * Tabel laporan hanya menyimpan jenis, periode, pembuat, dan tanggal dibuat.
 * Isi laporan direkap dari data transaksi pada periode tersebut lewat isi().
 */
class Laporan extends Model
{
    public const JENIS = ['peminjaman', 'buku', 'anggota', 'denda'];

    protected $table = 'laporan';

    protected $primaryKey = 'id_laporan';

    protected $fillable = [
        'id_petugas',
        'jenis_laporan',
        'periode_awal',
        'periode_akhir',
        'tgl_dibuat',
    ];

    protected function casts(): array
    {
        return [
            'periode_awal' => 'date:Y-m-d',
            'periode_akhir' => 'date:Y-m-d',
            'tgl_dibuat' => 'date:Y-m-d',
        ];
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'id_petugas', 'id_petugas');
    }

    /** Rekap isi laporan sesuai jenis dan periodenya. */
    public function isi(): array
    {
        $awal = $this->periode_awal->toDateString();
        $akhir = $this->periode_akhir->toDateString();

        return match ($this->jenis_laporan) {
            'peminjaman' => $this->rekapPeminjaman($awal, $akhir),
            'buku' => $this->rekapBuku($awal, $akhir),
            'anggota' => $this->rekapAnggota($awal, $akhir),
            'denda' => $this->rekapDenda($awal, $akhir),
        };
    }

    /** Peminjaman dan pengembalian (sirkulasi) pada periode. */
    private function rekapPeminjaman(string $awal, string $akhir): array
    {
        $dipinjam = Peminjaman::whereBetween('tgl_pinjam', [$awal, $akhir]);

        return [
            // Semua transaksi yang dibuat pada periode: pengajuan online maupun pinjam langsung.
            'transaksi_tercatat' => Peminjaman::whereBetween(DB::raw('DATE(created_at)'), [$awal, $akhir])->count(),
            'pengajuan_ditolak' => Peminjaman::where('status_pinjam', Peminjaman::STATUS_DITOLAK)
                ->whereBetween(DB::raw('DATE(tgl_verifikasi)'), [$awal, $akhir])->count(),
            'transaksi_pinjam' => (clone $dipinjam)->count(),
            'eksemplar_dipinjam' => DB::table('detail_peminjaman')
                ->join('peminjaman', 'peminjaman.id_peminjaman', '=', 'detail_peminjaman.id_peminjaman')
                ->whereBetween('peminjaman.tgl_pinjam', [$awal, $akhir])
                ->count(),
            'pengembalian' => Pengembalian::whereBetween('tgl_kembali', [$awal, $akhir])->count(),
            'pengembalian_terlambat' => Pengembalian::whereBetween('tgl_kembali', [$awal, $akhir])
                ->whereHas('peminjaman', fn ($q) => $q->whereColumn('pengembalian.tgl_kembali', '>', 'peminjaman.tgl_jatuh_tempo'))
                ->count(),
            'masih_dipinjam_saat_ini' => Peminjaman::whereIn('status_pinjam', [Peminjaman::STATUS_DIPINJAM, Peminjaman::STATUS_TERLAMBAT])->count(),
            'terlambat_saat_ini' => Peminjaman::where('status_pinjam', Peminjaman::STATUS_TERLAMBAT)->count(),
            'buku_terpopuler' => DB::table('detail_peminjaman')
                ->join('peminjaman', 'peminjaman.id_peminjaman', '=', 'detail_peminjaman.id_peminjaman')
                ->join('eksemplar_buku', 'eksemplar_buku.id_eksemplar', '=', 'detail_peminjaman.id_eksemplar')
                ->join('buku', 'buku.id_buku', '=', 'eksemplar_buku.id_buku')
                ->whereBetween('peminjaman.tgl_pinjam', [$awal, $akhir])
                ->groupBy('buku.id_buku', 'buku.judul')
                ->orderByDesc('jumlah')
                ->limit(5)
                ->get(['buku.id_buku', 'buku.judul', DB::raw('COUNT(*) as jumlah')]),
        ];
    }

    /** Koleksi buku: kondisi saat ini plus penambahan selama periode. */
    private function rekapBuku(string $awal, string $akhir): array
    {
        return [
            'total_judul' => Buku::count(),
            'total_eksemplar' => EksemplarBuku::count(),
            'eksemplar_per_status' => EksemplarBuku::query()
                ->select('status', DB::raw('COUNT(*) as jumlah'))
                ->groupBy('status')
                ->pluck('jumlah', 'status'),
            'judul_per_kategori' => Buku::query()
                ->select('kategori', DB::raw('COUNT(*) as jumlah'))
                ->groupBy('kategori')
                ->orderBy('kategori')
                ->pluck('jumlah', 'kategori'),
            'judul_baru' => Buku::whereBetween(DB::raw('DATE(created_at)'), [$awal, $akhir])->count(),
            'eksemplar_baru' => EksemplarBuku::whereBetween(DB::raw('DATE(created_at)'), [$awal, $akhir])->count(),
            'sumbangan_disetujui' => SumbanganBuku::where('status', SumbanganBuku::STATUS_DISETUJUI)
                ->whereBetween(DB::raw('DATE(tgl_verifikasi)'), [$awal, $akhir])->count(),
            'eksemplar_dari_sumbangan' => (int) SumbanganBuku::where('status', SumbanganBuku::STATUS_DISETUJUI)
                ->whereBetween(DB::raw('DATE(tgl_verifikasi)'), [$awal, $akhir])->sum('jumlah'),
        ];
    }

    /** Keanggotaan: kondisi saat ini plus aktivitas selama periode. */
    private function rekapAnggota(string $awal, string $akhir): array
    {
        return [
            'total_anggota' => Anggota::count(),
            'anggota_aktif' => Anggota::where('status_anggota', 'aktif')->count(),
            'anggota_tidak_aktif' => Anggota::where('status_anggota', 'tidak_aktif')->count(),
            'anggota_baru' => Anggota::whereBetween('tgl_daftar', [$awal, $akhir])->count(),
            'anggota_meminjam' => Peminjaman::whereBetween('tgl_pinjam', [$awal, $akhir])->distinct()->count('id_anggota'),
            'peminjam_teraktif' => DB::table('peminjaman')
                ->join('anggota', 'anggota.id_anggota', '=', 'peminjaman.id_anggota')
                ->join('pengguna', 'pengguna.id_pengguna', '=', 'anggota.id_pengguna')
                ->whereBetween('peminjaman.tgl_pinjam', [$awal, $akhir])
                ->groupBy('anggota.id_anggota', 'anggota.no_anggota', 'pengguna.nama')
                ->orderByDesc('jumlah_transaksi')
                ->limit(5)
                ->get(['anggota.id_anggota', 'anggota.no_anggota', 'pengguna.nama', DB::raw('COUNT(*) as jumlah_transaksi')]),
        ];
    }

    /** Denda yang dikenakan dan yang dibayar selama periode. */
    private function rekapDenda(string $awal, string $akhir): array
    {
        $dikenakan = Denda::whereBetween('tgl_denda', [$awal, $akhir]);

        return [
            'jumlah_denda_dikenakan' => (clone $dikenakan)->count(),
            'nominal_dikenakan' => (float) (clone $dikenakan)->sum('total_denda'),
            'nominal_per_jenis' => DB::table('detail_denda')
                ->join('denda', 'denda.id_denda', '=', 'detail_denda.id_denda')
                ->join('jenis_denda', 'jenis_denda.id_jenis_denda', '=', 'detail_denda.id_jenis_denda')
                ->whereBetween('denda.tgl_denda', [$awal, $akhir])
                ->groupBy('jenis_denda.nama_jenis')
                ->select('jenis_denda.nama_jenis', DB::raw('SUM(detail_denda.nominal) as total'))
                ->pluck('total', 'nama_jenis')
                ->map(fn ($n) => (float) $n),
            'jumlah_dilunasi' => Denda::where('status_bayar', Denda::LUNAS)->whereBetween('tgl_bayar', [$awal, $akhir])->count(),
            'nominal_dilunasi' => (float) Denda::where('status_bayar', Denda::LUNAS)->whereBetween('tgl_bayar', [$awal, $akhir])->sum('total_denda'),
            'nominal_belum_lunas_saat_ini' => (float) Denda::where('status_bayar', Denda::BELUM)->sum('total_denda'),
        ];
    }
}
