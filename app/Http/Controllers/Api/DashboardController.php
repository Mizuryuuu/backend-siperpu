<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Denda;
use App\Models\EksemplarBuku;
use App\Models\Peminjaman;
use App\Models\Petugas;
use App\Models\Reservasi;
use App\Models\SumbanganBuku;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Angka ringkasan untuk halaman utama tiap role.
 */
class DashboardController extends Controller
{
    private const SEDANG_DIPINJAM = [Peminjaman::STATUS_DIPINJAM, Peminjaman::STATUS_TERLAMBAT];

    public function anggota(Request $request): JsonResponse
    {
        $anggota = $request->user()->anggota;
        abort_if(! $anggota, 404, 'Data keanggotaan tidak ditemukan.');

        $id = $anggota->id_anggota;

        // Kuota dihitung per eksemplar, bukan per transaksi.
        $bukuAktif = Peminjaman::query()
            ->where('id_anggota', $id)
            ->whereIn('status_pinjam', Peminjaman::STATUS_AKTIF)
            ->withCount('eksemplar')
            ->get();

        return response()->json([
            'no_anggota' => $anggota->no_anggota,
            'status_anggota' => $anggota->status_anggota,
            'sedang_dipinjam' => (int) $bukuAktif->whereIn('status_pinjam', self::SEDANG_DIPINJAM)->sum('eksemplar_count'),
            'pengajuan_menunggu' => (int) $bukuAktif->where('status_pinjam', Peminjaman::STATUS_DIAJUKAN)->sum('eksemplar_count'),
            'kuota_terpakai' => (int) $bukuAktif->sum('eksemplar_count'),
            'kuota_pinjam' => config('perpustakaan.kuota_pinjam'),
            'lama_pinjam_hari' => config('perpustakaan.lama_pinjam_hari'),
            'reservasi_aktif' => Reservasi::query()
                ->where('id_anggota', $id)
                ->whereIn('status', [Reservasi::STATUS_MENGANTRE, Reservasi::STATUS_SIAP_DIAMBIL])
                ->count(),
            'sumbangan_disetujui' => SumbanganBuku::query()
                ->where('id_anggota', $id)
                ->where('status', SumbanganBuku::STATUS_DISETUJUI)
                ->count(),
            'denda_tertunggak' => (float) Denda::query()
                ->where('id_anggota', $id)
                ->where('status_bayar', Denda::BELUM)
                ->sum('total_denda'),
        ]);
    }

    public function petugas(): JsonResponse
    {
        $hariIni = now()->toDateString();

        return response()->json([
            'pengajuan_menunggu' => Peminjaman::where('status_pinjam', Peminjaman::STATUS_DIAJUKAN)->count(),
            'sedang_dipinjam' => EksemplarBuku::where('status', EksemplarBuku::STATUS_DIPINJAM)->count(),
            'jatuh_tempo_hari_ini' => Peminjaman::whereIn('status_pinjam', self::SEDANG_DIPINJAM)
                ->whereDate('tgl_jatuh_tempo', $hariIni)
                ->count(),
            'terlambat' => Peminjaman::whereIn('status_pinjam', self::SEDANG_DIPINJAM)
                ->whereDate('tgl_jatuh_tempo', '<', $hariIni)
                ->count(),
            'reservasi_aktif' => Reservasi::whereIn('status', [Reservasi::STATUS_MENGANTRE, Reservasi::STATUS_SIAP_DIAMBIL])->count(),
            'sumbangan_menunggu' => SumbanganBuku::where('status', SumbanganBuku::STATUS_MENUNGGU)->count(),
            'denda_belum_lunas' => (float) Denda::where('status_bayar', Denda::BELUM)->sum('total_denda'),
        ]);
    }

    public function kepala(): JsonResponse
    {
        return response()->json([
            'total_judul' => Buku::count(),
            'total_eksemplar' => EksemplarBuku::count(),
            'eksemplar_tersedia' => EksemplarBuku::where('status', EksemplarBuku::STATUS_TERSEDIA)->count(),
            'total_anggota' => Anggota::where('status_anggota', 'aktif')->count(),
            'total_petugas' => Petugas::count(),
            'peminjaman_aktif' => Peminjaman::whereIn('status_pinjam', self::SEDANG_DIPINJAM)->count(),
            'denda_belum_lunas' => (float) Denda::where('status_bayar', Denda::BELUM)->sum('total_denda'),
            'denda_terkumpul' => (float) Denda::where('status_bayar', Denda::LUNAS)->sum('total_denda'),
            'buku_per_kategori' => Buku::query()
                ->selectRaw('kategori, COUNT(*) as jumlah')
                ->groupBy('kategori')
                ->orderBy('kategori')
                ->get(),
        ]);
    }
}
