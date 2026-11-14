<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\EksemplarBuku;
use App\Models\Peminjaman;
use App\Models\Reservasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Reservasi buku yang stoknya habis (tambahan di luar SRS).
 *
 * Alur: anggota mengantre -> saat ada eksemplar kembali, eksemplar ditahan
 * untuk antrean pertama (EksemplarBuku::lepaskan) dan reservasi menjadi
 * siap_diambil sampai batas_ambil -> petugas menyerahkan buku (selesai,
 * menjadi peminjaman) atau reservasi kedaluwarsa dan antrean bergeser.
 */
class ReservasiController extends Controller
{
    // ---------- Anggota ----------

    /**
     * Reservasi milik anggota yang login; yang masih berjalan di atas.
     */
    public function milikAnggota(Request $request): JsonResponse
    {
        $anggota = $this->anggota($request);
        Reservasi::prosesKedaluwarsa();

        $daftar = Reservasi::query()
            ->where('id_anggota', $anggota->id_anggota)
            ->with(['buku:id_buku,judul,pengarang,kategori', 'eksemplar:id_eksemplar,kode_barcode'])
            ->orderByRaw('FIELD(status, ?, ?) desc', [Reservasi::STATUS_MENGANTRE, Reservasi::STATUS_SIAP_DIAMBIL])
            ->latest('id_reservasi')
            ->get()
            ->each(fn (Reservasi $r) => $r->setAttribute(
                'posisi_antrean',
                $r->status === Reservasi::STATUS_MENGANTRE ? $r->posisiAntrean() : null,
            ));

        return response()->json(['data' => $daftar]);
    }

    /**
     * Masuk antrean reservasi sebuah buku. Hanya untuk buku yang stoknya habis.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_buku' => ['required', 'integer', 'exists:buku,id_buku'],
        ]);

        $idAnggota = $this->anggota($request)->id_anggota;
        Reservasi::prosesKedaluwarsa();

        $reservasi = DB::transaction(function () use ($data, $idAnggota) {
            $anggota = Anggota::lockForUpdate()->findOrFail($idAnggota);
            $gagal = fn (string $pesan) => throw ValidationException::withMessages(['id_buku' => $pesan]);

            if ($anggota->status_anggota !== 'aktif') {
                $gagal('Keanggotaan Anda tidak aktif. Hubungi petugas perpustakaan.');
            }

            $perStatus = EksemplarBuku::where('id_buku', $data['id_buku'])
                ->lockForUpdate()
                ->pluck('status')
                ->countBy();

            if ($perStatus->get(EksemplarBuku::STATUS_TERSEDIA, 0) > 0) {
                $gagal('Buku ini masih tersedia. Silakan ajukan pinjam, tidak perlu reservasi.');
            }
            if ($perStatus->get(EksemplarBuku::STATUS_DIPINJAM, 0) + $perStatus->get(EksemplarBuku::STATUS_DITAHAN, 0) === 0) {
                $gagal('Buku ini tidak punya eksemplar yang bisa dipinjam.');
            }
            if ($anggota->sedangMemegangBuku($data['id_buku'])) {
                $gagal('Anda sudah mengajukan atau sedang meminjam buku ini.');
            }

            $sudahAda = $anggota->reservasi()
                ->where('id_buku', $data['id_buku'])
                ->whereIn('status', Reservasi::STATUS_AKTIF)
                ->exists();
            if ($sudahAda) {
                $gagal('Anda sudah punya reservasi untuk buku ini.');
            }

            return Reservasi::create([
                'id_anggota' => $anggota->id_anggota,
                'id_buku' => $data['id_buku'],
                'tgl_reservasi' => now(),
                'status' => Reservasi::STATUS_MENGANTRE,
            ]);
        });

        $posisi = $reservasi->posisiAntrean();

        return response()->json([
            'message' => "Reservasi dicatat. Anda di antrean nomor {$posisi}.",
            'reservasi' => $reservasi->load('buku:id_buku,judul,pengarang,kategori')->setAttribute('posisi_antrean', $posisi),
        ], 201);
    }

    // ---------- Petugas ----------

    /**
     * Antrean reservasi semua anggota.
     *
     * Query string:
     *   status    aktif (default: mengantre + siap_diambil) | mengantre |
     *             siap_diambil | selesai | kedaluwarsa | semua
     *   q         nama anggota, nomor anggota, atau judul buku
     *   per_page  default 15, maksimal 50
     */
    public function index(Request $request): JsonResponse
    {
        Reservasi::prosesKedaluwarsa();

        $status = (string) $request->query('status', 'aktif');
        $q = trim((string) $request->query('q', ''));
        $perPage = min(max((int) $request->query('per_page', 15), 1), 50);

        $daftar = Reservasi::query()
            ->when($status === 'aktif', fn (Builder $query) => $query->whereIn('status', Reservasi::STATUS_AKTIF))
            ->when(! in_array($status, ['aktif', 'semua', ''], true), fn (Builder $query) => $query->where('status', $status))
            ->when($q !== '', function (Builder $query) use ($q) {
                $query->where(function (Builder $w) use ($q) {
                    $w->whereHas('buku', fn (Builder $b) => $b->where('judul', 'like', "%{$q}%"))
                        ->orWhereHas('anggota', function (Builder $a) use ($q) {
                            $a->where('no_anggota', 'like', "%{$q}%")
                                ->orWhereHas('pengguna', fn (Builder $p) => $p->where('nama', 'like', "%{$q}%"));
                        });
                });
            })
            ->with([
                'anggota.pengguna:id_pengguna,nama,no_telp',
                'buku:id_buku,judul,pengarang',
                'eksemplar:id_eksemplar,kode_barcode',
            ])
            // Yang siap diambil di atas, lalu urut waktu reservasi (urutan antrean).
            ->orderByRaw('status = ? desc', [Reservasi::STATUS_SIAP_DIAMBIL])
            ->orderBy('tgl_reservasi')
            ->orderBy('id_reservasi')
            ->paginate($perPage);

        $daftar->getCollection()->each(fn (Reservasi $r) => $r->setAttribute(
            'posisi_antrean',
            $r->status === Reservasi::STATUS_MENGANTRE ? $r->posisiAntrean() : null,
        ));

        return response()->json($daftar);
    }

    /**
     * Anggota mengambil buku yang ditahan: reservasi selesai dan langsung
     * menjadi peminjaman berstatus dipinjam.
     */
    public function selesai(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'lama_pinjam' => ['nullable', 'integer', Rule::in(config('perpustakaan.pilihan_lama_pinjam'))],
        ], [], ['lama_pinjam' => 'lama pinjam']);

        $petugas = $request->user()->petugas;
        abort_if(! $petugas, 403, 'Data petugas tidak ditemukan.');

        $lama = (int) ($data['lama_pinjam'] ?? config('perpustakaan.lama_pinjam_hari'));
        Reservasi::prosesKedaluwarsa();

        [$reservasi, $peminjaman] = DB::transaction(function () use ($id, $petugas, $lama) {
            $reservasi = Reservasi::lockForUpdate()->findOrFail($id);
            $gagal = fn (string $pesan) => throw ValidationException::withMessages(['status' => $pesan]);

            if ($reservasi->status !== Reservasi::STATUS_SIAP_DIAMBIL) {
                $gagal(match ($reservasi->status) {
                    Reservasi::STATUS_MENGANTRE => 'Buku untuk reservasi ini belum tersedia.',
                    Reservasi::STATUS_KEDALUWARSA => 'Reservasi ini sudah kedaluwarsa.',
                    default => 'Reservasi ini sudah selesai.',
                });
            }

            $anggota = Anggota::lockForUpdate()->findOrFail($reservasi->id_anggota);
            if ($anggota->status_anggota !== 'aktif') {
                $gagal('Keanggotaan anggota ini tidak aktif.');
            }

            $kuota = config('perpustakaan.kuota_pinjam');
            if ($anggota->kuotaTerpakai() >= $kuota) {
                $gagal("Kuota pinjam anggota ini sudah penuh (maksimal {$kuota} buku).");
            }

            $eksemplar = EksemplarBuku::lockForUpdate()->find($reservasi->id_eksemplar);
            if (! $eksemplar || $eksemplar->status !== EksemplarBuku::STATUS_DITAHAN) {
                $gagal('Eksemplar yang ditahan untuk reservasi ini tidak ditemukan.');
            }

            $peminjaman = Peminjaman::create([
                'id_anggota' => $anggota->id_anggota,
                'id_petugas' => $petugas->id_petugas,
                'tgl_pinjam' => today()->toDateString(),
                'tgl_jatuh_tempo' => today()->addDays($lama)->toDateString(),
                'status_pinjam' => Peminjaman::STATUS_DIPINJAM,
                'tgl_verifikasi' => now(),
            ]);
            $peminjaman->eksemplar()->attach($eksemplar->id_eksemplar);
            $eksemplar->update(['status' => EksemplarBuku::STATUS_DIPINJAM]);
            $reservasi->update(['status' => Reservasi::STATUS_SELESAI]);

            return [$reservasi, $peminjaman];
        });

        return response()->json([
            'message' => 'Buku diserahkan. Reservasi selesai dan tercatat sebagai peminjaman.',
            'reservasi' => $reservasi,
            'peminjaman' => $peminjaman->load('eksemplar.buku:id_buku,judul'),
        ]);
    }

    private function anggota(Request $request): Anggota
    {
        $anggota = $request->user()->anggota;
        abort_if(! $anggota, 404, 'Data keanggotaan tidak ditemukan.');

        return $anggota;
    }
}
