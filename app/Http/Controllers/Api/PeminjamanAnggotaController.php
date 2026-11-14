<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\EksemplarBuku;
use App\Models\Peminjaman;
use App\Models\Reservasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Peminjaman dari sisi anggota (SRS Proses 5): mengajukan pinjam secara
 * online dan melihat pinjaman miliknya sendiri. Verifikasi dilakukan petugas
 * di SirkulasiController.
 */
class PeminjamanAnggotaController extends Controller
{
    /**
     * Semua pinjaman milik anggota yang login, terbaru di atas.
     *
     * Query string:
     *   riwayat  1 = hanya yang sudah selesai (dikembalikan / ditolak)
     *            0 = hanya yang masih berjalan (diajukan, dipinjam, terlambat)
     *            kosong = semuanya
     */
    public function index(Request $request): JsonResponse
    {
        $anggota = $this->anggota($request);
        Peminjaman::tandaiTerlambat();

        $pinjaman = Peminjaman::query()
            ->where('id_anggota', $anggota->id_anggota)
            ->when($request->filled('riwayat'), function ($query) use ($request) {
                $request->boolean('riwayat')
                    ? $query->whereNotIn('status_pinjam', Peminjaman::STATUS_AKTIF)
                    : $query->whereIn('status_pinjam', Peminjaman::STATUS_AKTIF);
            })
            ->with(['eksemplar.buku:id_buku,judul,pengarang,kategori', 'pengembalian'])
            ->latest('id_peminjaman')
            ->get();

        return response()->json([
            'data' => $pinjaman,
            'kuota_terpakai' => $anggota->kuotaTerpakai(),
            'kuota_pinjam' => config('perpustakaan.kuota_pinjam'),
        ]);
    }

    /**
     * Ajukan pinjam satu buku. Satu eksemplar yang tersedia langsung ditahan
     * sampai petugas menyetujui atau menolak pengajuan.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_buku' => ['required', 'integer', 'exists:buku,id_buku'],
        ]);

        $idAnggota = $this->anggota($request)->id_anggota;
        Reservasi::prosesKedaluwarsa();

        $peminjaman = DB::transaction(function () use ($data, $idAnggota) {
            // Baris anggota dikunci supaya dua pengajuan bersamaan tidak melewati kuota.
            $anggota = Anggota::lockForUpdate()->findOrFail($idAnggota);

            if ($anggota->status_anggota !== 'aktif') {
                throw ValidationException::withMessages([
                    'id_buku' => 'Keanggotaan Anda tidak aktif. Hubungi petugas perpustakaan.',
                ]);
            }

            $kuota = config('perpustakaan.kuota_pinjam');
            if ($anggota->kuotaTerpakai() >= $kuota) {
                throw ValidationException::withMessages([
                    'id_buku' => "Kuota pinjam Anda sudah penuh (maksimal {$kuota} buku).",
                ]);
            }

            if ($anggota->sedangMemegangBuku($data['id_buku'])) {
                throw ValidationException::withMessages([
                    'id_buku' => 'Anda sudah mengajukan atau sedang meminjam buku ini.',
                ]);
            }

            $eksemplar = EksemplarBuku::query()
                ->where('id_buku', $data['id_buku'])
                ->where('status', EksemplarBuku::STATUS_TERSEDIA)
                ->orderBy('id_eksemplar')
                ->lockForUpdate()
                ->first();

            if (! $eksemplar) {
                throw ValidationException::withMessages([
                    'id_buku' => 'Stok buku ini sedang habis.',
                ]);
            }

            $peminjaman = Peminjaman::create([
                'id_anggota' => $anggota->id_anggota,
                'status_pinjam' => Peminjaman::STATUS_DIAJUKAN,
            ]);
            $peminjaman->eksemplar()->attach($eksemplar->id_eksemplar);
            $eksemplar->update(['status' => EksemplarBuku::STATUS_DITAHAN]);

            return $peminjaman;
        });

        $peminjaman->load('eksemplar.buku:id_buku,judul,pengarang,kategori');

        return response()->json([
            'message' => 'Pengajuan pinjam terkirim. Tunggu verifikasi petugas.',
            'peminjaman' => $peminjaman,
        ], 201);
    }

    private function anggota(Request $request): Anggota
    {
        $anggota = $request->user()->anggota;
        abort_if(! $anggota, 404, 'Data keanggotaan tidak ditemukan.');

        return $anggota;
    }
}
