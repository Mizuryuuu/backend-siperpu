<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Laporan aktivitas perpustakaan.
 *  - Petugas membuat dan melihat laporan (SRS Proses 12).
 *  - Kepala Perpustakaan membaca laporan (SRS Proses 13).
 * Daftar dan detail dipakai bersama oleh kedua role.
 */
class LaporanController extends Controller
{
    /**
     * Query string: jenis (peminjaman | buku | anggota | denda),
     * dari & sampai (tanggal, menyaring laporan yang periodenya beririsan),
     * per_page (default 15, maksimal 50).
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'jenis' => ['nullable', Rule::in(Laporan::JENIS)],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);
        $perPage = min(max((int) $request->query('per_page', 15), 1), 50);

        $daftar = Laporan::query()
            ->with('petugas.pengguna:id_pengguna,nama')
            ->when($request->filled('jenis'), fn (Builder $q) => $q->where('jenis_laporan', $request->query('jenis')))
            ->when($request->filled('dari'), fn (Builder $q) => $q->whereDate('periode_akhir', '>=', $request->query('dari')))
            ->when($request->filled('sampai'), fn (Builder $q) => $q->whereDate('periode_awal', '<=', $request->query('sampai')))
            ->latest('id_laporan')
            ->paginate($perPage);

        return response()->json($daftar);
    }

    /**
     * Detail laporan beserta isi rekapnya.
     */
    public function show(Laporan $laporan): JsonResponse
    {
        $laporan->load('petugas.pengguna:id_pengguna,nama');

        return response()->json([
            ...$laporan->toArray(),
            'isi' => $laporan->isi(),
        ]);
    }

    /**
     * Petugas membuat laporan untuk satu jenis dan periode.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'jenis_laporan' => ['required', Rule::in(Laporan::JENIS)],
            'periode_awal' => ['required', 'date'],
            'periode_akhir' => ['required', 'date', 'after_or_equal:periode_awal'],
        ], [
            'periode_akhir.after_or_equal' => 'Periode akhir tidak boleh sebelum periode awal.',
        ], [
            'jenis_laporan' => 'jenis laporan',
            'periode_awal' => 'periode awal',
            'periode_akhir' => 'periode akhir',
        ]);

        $user = $request->user();
        $petugas = $user->petugas;
        abort_if(! $petugas && $user->role !== 'kepala', 403, 'Akses ditolak.');

        $laporan = Laporan::create([
            ...$data,
            'id_petugas' => $petugas?->id_petugas,
            'tgl_dibuat' => today()->toDateString(),
        ]);

        return response()->json([
            'message' => 'Laporan dibuat dan bisa dibaca Kepala Perpustakaan.',
            'laporan' => [
                ...$laporan->load('petugas.pengguna:id_pengguna,nama')->toArray(),
                'isi' => $laporan->isi(),
            ],
        ], 201);
    }
    public function pdf(Laporan $laporan)
    {
        $laporan->load('petugas.pengguna:id_pengguna,nama');

        $pdf = Pdf::loadView('laporan.pdf', [
            'laporan' => $laporan,
            'isi' => $laporan->isi(),
        ])->setPaper('a4', 'portrait');

        $namaFile = "laporan-{$laporan->jenis_laporan}-{$laporan->id_laporan}.pdf";

        return $pdf->download($namaFile);
    }
}
