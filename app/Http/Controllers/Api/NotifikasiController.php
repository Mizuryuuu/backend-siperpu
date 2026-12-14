<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Notifikasi di dalam aplikasi milik pengguna yang login (semua role).
 */
class NotifikasiController extends Controller
{
    /**
     * Query string: belum_dibaca=1 untuk hanya yang belum dibaca.
     */
    public function index(Request $request): JsonResponse
    {
        // Pinjaman yang baru melewati jatuh tempo ikut memunculkan notifikasi "terlambat".
        Peminjaman::tandaiTerlambat();

        $pengguna = $request->user();
        $daftar = ($request->boolean('belum_dibaca') ? $pengguna->unreadNotifications() : $pengguna->notifications())
            ->limit(50)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                ...$n->data,
                'dibaca' => $n->read_at !== null,
                'dibaca_pada' => $n->read_at,
                'dibuat_pada' => $n->created_at,
            ]);

        return response()->json([
            'data' => $daftar,
            'jumlah_belum_dibaca' => $pengguna->unreadNotifications()->count(),
        ]);
    }

    public function baca(Request $request, string $id): JsonResponse
    {
        $notifikasi = $request->user()->notifications()->findOrFail($id);
        $notifikasi->markAsRead();

        return response()->json(['message' => 'Notifikasi ditandai sudah dibaca.']);
    }

    public function bacaSemua(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['message' => 'Semua notifikasi ditandai sudah dibaca.']);
    }
}
