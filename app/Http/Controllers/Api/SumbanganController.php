<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\SumbanganBuku;
use App\Notifications\NotifikasiPerpustakaan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sumbangan buku (SRS Proses 11, alur diubah): baik yang diajukan anggota
 * secara online maupun yang dicatat petugas di meja berstatus "menunggu"
 * sampai diverifikasi. Jika disetujui, bukunya masuk katalog.
 */
class SumbanganController extends Controller
{
    private const NAMA_KOLOM = [
        'nama_donatur' => 'nama donatur',
        'alasan_penolakan' => 'alasan penolakan',
        'id_buku' => 'buku',
        ...KelolaBukuController::NAMA_KOLOM,
    ];

    // ---------- Anggota ----------

    public function milikAnggota(Request $request): JsonResponse
    {
        $anggota = $request->user()->anggota;
        abort_if(! $anggota, 404, 'Data keanggotaan tidak ditemukan.');

        return response()->json([
            'data' => SumbanganBuku::query()
                ->where('id_anggota', $anggota->id_anggota)
                ->with('buku:id_buku,judul')
                ->latest('id_sumbangan')
                ->get(),
        ]);
    }

    public function ajukan(Request $request): JsonResponse
    {
        $anggota = $request->user()->anggota;
        abort_if(! $anggota, 404, 'Data keanggotaan tidak ditemukan.');

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'pengarang' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $sumbangan = SumbanganBuku::create([
            ...$data,
            'id_anggota' => $anggota->id_anggota,
            'nama_donatur' => $request->user()->nama,
            'tgl_sumbangan' => today()->toDateString(),
            'status' => SumbanganBuku::STATUS_MENUNGGU,
        ]);

        return response()->json([
            'message' => 'Pengajuan sumbangan terkirim. Bawa bukunya ke perpustakaan untuk diverifikasi petugas.',
            'sumbangan' => $sumbangan,
        ], 201);
    }

    // ---------- Petugas ----------

    /**
     * Query string: status (menunggu | disetujui | ditolak), q (donatur atau judul), per_page.
     */
    public function index(Request $request): JsonResponse
    {
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));
        $perPage = min(max((int) $request->query('per_page', 15), 1), 50);

        $daftar = SumbanganBuku::query()
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->when($q !== '', function (Builder $query) use ($q) {
                $query->where(function (Builder $w) use ($q) {
                    $w->where('nama_donatur', 'like', "%{$q}%")->orWhere('judul', 'like', "%{$q}%");
                });
            })
            ->with(['anggota:id_anggota,no_anggota', 'buku:id_buku,judul', 'petugas.pengguna:id_pengguna,nama'])
            ->orderByRaw('status = ? desc', [SumbanganBuku::STATUS_MENUNGGU])
            ->latest('id_sumbangan')
            ->paginate($perPage);

        return response()->json($daftar);
    }

    /**
     * Catat sumbangan yang diserahkan langsung di meja (donatur boleh bukan anggota).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama_donatur' => ['required', 'string', 'max:100'],
            'judul' => ['required', 'string', 'max:200'],
            'pengarang' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:50'],
        ], [], self::NAMA_KOLOM);

        $sumbangan = SumbanganBuku::create([
            ...$data,
            'tgl_sumbangan' => today()->toDateString(),
            'status' => SumbanganBuku::STATUS_MENUNGGU,
        ]);

        return response()->json([
            'message' => 'Sumbangan dicatat dan menunggu verifikasi.',
            'sumbangan' => $sumbangan,
        ], 201);
    }

    /**
     * Setujui sumbangan: eksemplar sejumlah yang disumbangkan masuk katalog.
     *
     * Body: id_buku untuk menambah ke judul yang sudah ada, ATAU data buku baru
     * (penerbit, tahun_terbit, kategori wajib; judul dan pengarang boleh
     * dikoreksi, bawaannya dari data sumbangan).
     */
    public function setujui(Request $request, int $id): JsonResponse
    {
        $petugas = $request->user()->petugas;
        abort_if(! $petugas, 403, 'Data petugas tidak ditemukan.');

        if ($request->filled('id_buku')) {
            $data = $request->validate(['id_buku' => ['integer', 'exists:buku,id_buku']], [], self::NAMA_KOLOM);
        } else {
            $aturan = KelolaBukuController::aturanBuku();
            $aturan['judul'][0] = $aturan['pengarang'][0] = 'nullable';
            $data = $request->validate($aturan, [], self::NAMA_KOLOM);
        }

        $sumbangan = DB::transaction(function () use ($id, $data, $petugas) {
            $sumbangan = $this->menungguTerkunci($id);

            $buku = isset($data['id_buku'])
                ? Buku::lockForUpdate()->findOrFail($data['id_buku'])
                : Buku::create([
                    ...array_filter($data, fn ($nilai) => $nilai !== null),
                    'judul' => $data['judul'] ?? $sumbangan->judul,
                    'pengarang' => $data['pengarang'] ?? $sumbangan->pengarang,
                ]);

            $buku->tambahEksemplar($sumbangan->jumlah);

            $sumbangan->update([
                'id_buku' => $buku->id_buku,
                'id_petugas' => $petugas->id_petugas,
                'status' => SumbanganBuku::STATUS_DISETUJUI,
                'tgl_verifikasi' => now(),
            ]);

            $sumbangan->anggota?->beriTahu(
                NotifikasiPerpustakaan::SUMBANGAN_DISETUJUI,
                'Sumbangan disetujui',
                "Terima kasih! {$sumbangan->jumlah} eksemplar \"{$sumbangan->judul}\" sudah masuk katalog.",
            );

            return $sumbangan;
        });

        return response()->json([
            'message' => "Sumbangan disetujui. {$sumbangan->jumlah} eksemplar masuk katalog.",
            'sumbangan' => $sumbangan->load('buku:id_buku,judul'),
        ]);
    }

    public function tolak(Request $request, int $id): JsonResponse
    {
        $petugas = $request->user()->petugas;
        abort_if(! $petugas, 403, 'Data petugas tidak ditemukan.');

        $data = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:255'],
        ], [], self::NAMA_KOLOM);

        $sumbangan = DB::transaction(function () use ($id, $data, $petugas) {
            $sumbangan = $this->menungguTerkunci($id);
            $sumbangan->update([
                'id_petugas' => $petugas->id_petugas,
                'status' => SumbanganBuku::STATUS_DITOLAK,
                'tgl_verifikasi' => now(),
                'alasan_penolakan' => $data['alasan_penolakan'],
            ]);

            $sumbangan->anggota?->beriTahu(
                NotifikasiPerpustakaan::SUMBANGAN_DITOLAK,
                'Sumbangan ditolak',
                "Sumbangan \"{$sumbangan->judul}\" ditolak. Alasan: {$data['alasan_penolakan']}",
            );

            return $sumbangan;
        });

        return response()->json([
            'message' => 'Sumbangan ditolak.',
            'sumbangan' => $sumbangan,
        ]);
    }

    private function menungguTerkunci(int $id): SumbanganBuku
    {
        $sumbangan = SumbanganBuku::lockForUpdate()->findOrFail($id);

        if ($sumbangan->status !== SumbanganBuku::STATUS_MENUNGGU) {
            throw ValidationException::withMessages(['status' => 'Sumbangan ini sudah diverifikasi sebelumnya.']);
        }

        return $sumbangan;
    }
}
