<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\DetailDenda;
use App\Models\EksemplarBuku;
use App\Models\Reservasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Kelola buku dan eksemplar oleh petugas (SRS Proses 10).
 * Melihat katalog tetap lewat BukuController.
 */
class KelolaBukuController extends Controller
{
    /** Status yang boleh diatur manual; dipinjam dan ditahan hanya berubah lewat sirkulasi. */
    private const STATUS_MANUAL = [
        EksemplarBuku::STATUS_TERSEDIA,
        EksemplarBuku::STATUS_RUSAK,
        EksemplarBuku::STATUS_HILANG,
    ];

    private const SEDANG_DIPAKAI = [EksemplarBuku::STATUS_DIPINJAM, EksemplarBuku::STATUS_DITAHAN];

    /**
     * Aturan validasi data buku; dipakai juga saat menyetujui sumbangan buku baru.
     */
    public static function aturanBuku(): array
    {
        return [
            'judul' => ['required', 'string', 'max:200'],
            'pengarang' => ['required', 'string', 'max:100'],
            'penerbit' => ['required', 'string', 'max:100'],
            'tahun_terbit' => ['required', 'integer', 'min:1901', 'max:'.now()->year],
            'isbn' => ['nullable', 'string', 'max:20'],
            'kategori' => ['required', 'string', 'max:50'],
            'lokasi_rak' => ['nullable', 'string', 'max:30'],
            'nomor_panggil' => ['nullable', 'string', 'max:30'],
            'bahasa' => ['nullable', 'string', 'max:30'],
            'jumlah_halaman' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'cover' => ['nullable', 'url', 'max:255'],
            'sinopsis' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public const NAMA_KOLOM = [
        'tahun_terbit' => 'tahun terbit',
        'lokasi_rak' => 'lokasi rak',
        'nomor_panggil' => 'nomor panggil',
        'jumlah_halaman' => 'jumlah halaman',
        'jumlah_eksemplar' => 'jumlah eksemplar',
        'cover' => 'alamat sampul',
    ];

    /**
     * Tambah judul baru beserta sejumlah eksemplar.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            ...self::aturanBuku(),
            'jumlah_eksemplar' => ['required', 'integer', 'min:0', 'max:50'],
        ], [], self::NAMA_KOLOM);

        $buku = DB::transaction(function () use ($data) {
            $buku = Buku::create(collect($data)->except('jumlah_eksemplar')->all());
            $buku->tambahEksemplar($data['jumlah_eksemplar']);

            return $buku;
        });

        return response()->json([
            'message' => 'Buku ditambahkan ke katalog.',
            'buku' => $buku,
        ], 201);
    }

    public function update(Request $request, Buku $buku): JsonResponse
    {
        $buku->update($request->validate(self::aturanBuku(), [], self::NAMA_KOLOM));

        return response()->json([
            'message' => 'Data buku diperbarui.',
            'buku' => $buku,
        ]);
    }

    /**
     * Hapus judul. Ditolak jika bukunya sudah punya riwayat transaksi,
     * supaya riwayat peminjaman dan denda tidak hilang.
     */
    public function destroy(Buku $buku): JsonResponse
    {
        $punyaRiwayat = $buku->eksemplar()->whereHas('peminjaman')->exists()
            || Reservasi::where('id_buku', $buku->id_buku)->exists()
            || DetailDenda::where('id_buku', $buku->id_buku)->exists();

        if ($punyaRiwayat) {
            throw ValidationException::withMessages([
                'buku' => 'Buku ini sudah punya riwayat peminjaman atau reservasi, jadi tidak bisa dihapus. Tandai eksemplarnya rusak atau hilang jika sudah tidak dipakai.',
            ]);
        }

        $buku->delete(); // eksemplar ikut terhapus (cascade)

        return response()->json(['message' => 'Buku dihapus dari katalog.']);
    }

    /**
     * Tambah eksemplar untuk judul yang sudah ada.
     */
    public function tambahEksemplar(Request $request, Buku $buku): JsonResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1', 'max:50'],
            'lokasi_rak' => ['nullable', 'string', 'max:30'],
        ], [], self::NAMA_KOLOM);

        DB::transaction(fn () => $buku->tambahEksemplar($data['jumlah'], $data['lokasi_rak'] ?? null));

        return response()->json(['message' => "{$data['jumlah']} eksemplar ditambahkan."], 201);
    }

    /**
     * Ubah kondisi, status, atau lokasi rak satu eksemplar.
     * Untuk eksemplar yang sedang dipinjam/ditahan, jangan kirim status.
     */
    public function updateEksemplar(Request $request, EksemplarBuku $eksemplar): JsonResponse
    {
        $data = $request->validate([
            'kondisi' => ['required', Rule::in(['baik', 'rusak_ringan', 'rusak_berat'])],
            'status' => ['nullable', Rule::in(self::STATUS_MANUAL)],
            'lokasi_rak' => ['nullable', 'string', 'max:30'],
        ], [], self::NAMA_KOLOM);

        DB::transaction(function () use ($eksemplar, $data) {
            $eksemplar = EksemplarBuku::lockForUpdate()->findOrFail($eksemplar->id_eksemplar);

            if (in_array($eksemplar->status, self::SEDANG_DIPAKAI, true)) {
                // Sedang dipinjam/ditahan: status tidak boleh diubah dari sini.
                if (isset($data['status'])) {
                    throw ValidationException::withMessages([
                        'status' => 'Eksemplar sedang dipinjam atau ditahan. Statusnya hanya berubah lewat sirkulasi.',
                    ]);
                }
                $eksemplar->update(['kondisi' => $data['kondisi'], 'lokasi_rak' => $data['lokasi_rak'] ?? null]);

                return;
            }

            $statusBaru = $data['status'] ?? $eksemplar->status;
            $kembaliKeRak = $statusBaru === EksemplarBuku::STATUS_TERSEDIA
                && $eksemplar->status !== EksemplarBuku::STATUS_TERSEDIA;

            $eksemplar->update([
                'kondisi' => $data['kondisi'],
                'lokasi_rak' => $data['lokasi_rak'] ?? null,
                'status' => $kembaliKeRak ? $eksemplar->status : $statusBaru,
            ]);

            // Eksemplar yang kembali layak pinjam bisa langsung ditahan untuk antrean reservasi.
            if ($kembaliKeRak) {
                $eksemplar->lepaskan();
            }
        });

        return response()->json([
            'message' => 'Data eksemplar diperbarui.',
            'eksemplar' => $eksemplar->fresh(),
        ]);
    }

    /**
     * Hapus eksemplar yang salah input. Ditolak jika pernah dipinjam atau sedang dipakai.
     */
    public function destroyEksemplar(EksemplarBuku $eksemplar): JsonResponse
    {
        if (in_array($eksemplar->status, self::SEDANG_DIPAKAI, true) || $eksemplar->peminjaman()->exists()) {
            throw ValidationException::withMessages([
                'eksemplar' => 'Eksemplar ini pernah atau sedang dipinjam, jadi tidak bisa dihapus. Ubah statusnya menjadi rusak atau hilang.',
            ]);
        }

        $eksemplar->delete();

        return response()->json(['message' => 'Eksemplar dihapus.']);
    }
}
