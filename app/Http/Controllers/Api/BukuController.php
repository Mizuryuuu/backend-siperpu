<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\EksemplarBuku;
use App\Models\Reservasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Katalog buku (SRS Proses 4: Mencari Buku).
 * Bagian tambah/ubah/hapus buku dan eksemplar (Proses 10) belum dibuat.
 */
class BukuController extends Controller
{
    /**
     * Daftar buku dengan pencarian dan filter.
     *
     * Query string:
     *   q         kata kunci (judul, pengarang, kategori, atau ISBN)
     *   kategori  nama kategori persis
     *   tersedia  1 = hanya buku yang masih punya eksemplar tersedia
     *   per_page  jumlah per halaman (default 12, maksimal 50)
     */
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $perPage = min(max((int) $request->query('per_page', 12), 1), 50);

        // Lepas dulu eksemplar yang ditahan untuk reservasi kedaluwarsa, supaya stok akurat.
        Reservasi::prosesKedaluwarsa();

        $buku = Buku::query()
            ->denganStok()
            ->when($q !== '', function (Builder $query) use ($q) {
                $query->where(function (Builder $w) use ($q) {
                    $w->where('judul', 'like', "%{$q}%")
                        ->orWhere('pengarang', 'like', "%{$q}%")
                        ->orWhere('kategori', 'like', "%{$q}%")
                        ->orWhere('isbn', 'like', "%{$q}%");
                });
            })
            ->when($kategori !== '', fn (Builder $query) => $query->where('kategori', $kategori))
            ->when($request->boolean('tersedia'), function (Builder $query) {
                $query->whereHas('eksemplar', fn (Builder $e) => $e->where('status', EksemplarBuku::STATUS_TERSEDIA));
            })
            ->orderBy('judul')
            ->paginate($perPage);

        return response()->json($buku);
    }

    /**
     * Daftar kategori yang ada, untuk tombol filter di katalog.
     */
    public function kategori(): JsonResponse
    {
        return response()->json(
            Buku::query()->select('kategori')->distinct()->orderBy('kategori')->pluck('kategori')
        );
    }

    /**
     * Detail satu buku beserta daftar eksemplar fisiknya.
     */
    public function show(Buku $buku): JsonResponse
    {
        Reservasi::prosesKedaluwarsa();

        $buku->load(['eksemplar' => fn ($e) => $e->orderBy('kode_barcode')]);
        $buku->loadCount([
            'eksemplar as total_eksemplar',
            'eksemplar as stok' => fn (Builder $e) => $e->where('status', EksemplarBuku::STATUS_TERSEDIA),
            'reservasi as antrean_reservasi' => fn (Builder $r) => $r->where('status', Reservasi::STATUS_MENGANTRE),
        ]);

        return response()->json($buku);
    }
}
