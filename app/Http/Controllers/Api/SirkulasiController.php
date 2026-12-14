<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Denda;
use App\Models\EksemplarBuku;
use App\Models\JenisDenda;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\Petugas;
use App\Models\Reservasi;
use App\Notifications\NotifikasiPerpustakaan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Sirkulasi dari sisi petugas (SRS Proses 5, 8, 9): verifikasi pengajuan,
 * peminjaman langsung di meja, dan pengembalian beserta perhitungan denda.
 */
class SirkulasiController extends Controller
{
    private const SEDANG_DIPINJAM = [Peminjaman::STATUS_DIPINJAM, Peminjaman::STATUS_TERLAMBAT];

    private const RELASI = [
        'anggota.pengguna:id_pengguna,nama,no_telp',
        'eksemplar.buku:id_buku,judul,pengarang,kategori',
        'petugas.pengguna:id_pengguna,nama',
        'pengembalian',
    ];

    /**
     * Daftar transaksi peminjaman.
     *
     * Query string:
     *   status    diajukan | dipinjam | terlambat | dikembalikan | ditolak,
     *             atau "berjalan" untuk dipinjam + terlambat
     *   q         nama anggota, nomor anggota, barcode, atau judul buku
     *   per_page  default 15, maksimal 50
     */
    public function index(Request $request): JsonResponse
    {
        Peminjaman::tandaiTerlambat();

        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));
        $perPage = min(max((int) $request->query('per_page', 15), 1), 50);

        $daftar = Peminjaman::query()
            ->when($status === 'berjalan', fn (Builder $query) => $query->whereIn('status_pinjam', self::SEDANG_DIPINJAM))
            ->when($status !== '' && $status !== 'berjalan', fn (Builder $query) => $query->where('status_pinjam', $status))
            ->when($q !== '', function (Builder $query) use ($q) {
                $query->where(function (Builder $w) use ($q) {
                    $w->whereHas('anggota', function (Builder $a) use ($q) {
                        $a->where('no_anggota', 'like', "%{$q}%")
                            ->orWhereHas('pengguna', fn (Builder $p) => $p->where('nama', 'like', "%{$q}%"));
                    })->orWhereHas('eksemplar', function (Builder $e) use ($q) {
                        $e->where('kode_barcode', 'like', "%{$q}%")
                            ->orWhereHas('buku', fn (Builder $b) => $b->where('judul', 'like', "%{$q}%"));
                    });
                });
            })
            ->with(self::RELASI)
            // Pengajuan diurutkan dari yang paling lama menunggu; lainnya dari yang terbaru.
            ->when(
                $status === Peminjaman::STATUS_DIAJUKAN,
                fn (Builder $query) => $query->oldest('id_peminjaman'),
                fn (Builder $query) => $query->latest('id_peminjaman'),
            )
            ->paginate($perPage);

        return response()->json($daftar);
    }

    /**
     * Angka acuan untuk formulir sirkulasi: pilihan lama pinjam, kuota, dan tarif denda.
     */
    public function acuan(): JsonResponse
    {
        return response()->json([
            'lama_pinjam_hari' => config('perpustakaan.lama_pinjam_hari'),
            'pilihan_lama_pinjam' => config('perpustakaan.pilihan_lama_pinjam'),
            'kuota_pinjam' => config('perpustakaan.kuota_pinjam'),
            'tarif' => JenisDenda::pluck('tarif', 'nama_jenis')->map(fn ($t) => (float) $t),
        ]);
    }

    /**
     * Cari anggota untuk peminjaman langsung (nama atau nomor anggota).
     */
    public function cariAnggota(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([]);
        }

        $hasil = Anggota::query()
            ->with('pengguna:id_pengguna,nama,no_telp')
            ->where(function (Builder $w) use ($q) {
                $w->where('no_anggota', 'like', "%{$q}%")
                    ->orWhereHas('pengguna', fn (Builder $p) => $p->where('nama', 'like', "%{$q}%"));
            })
            ->orderBy('no_anggota')
            ->limit(8)
            ->get()
            ->map(fn (Anggota $a) => [
                'id_anggota' => $a->id_anggota,
                'no_anggota' => $a->no_anggota,
                'nama' => $a->pengguna?->nama,
                'status_anggota' => $a->status_anggota,
                'kuota_terpakai' => $a->kuotaTerpakai(),
            ]);

        return response()->json($hasil);
    }

    /**
     * Cari eksemplar yang tersedia di rak (barcode atau judul buku).
     */
    public function cariEksemplar(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([]);
        }

        Reservasi::prosesKedaluwarsa();

        $hasil = EksemplarBuku::query()
            ->with('buku:id_buku,judul,pengarang')
            ->where('status', EksemplarBuku::STATUS_TERSEDIA)
            ->where(function (Builder $w) use ($q) {
                $w->where('kode_barcode', 'like', "%{$q}%")
                    ->orWhereHas('buku', fn (Builder $b) => $b->where('judul', 'like', "%{$q}%"));
            })
            ->orderBy('kode_barcode')
            ->limit(8)
            ->get();

        return response()->json($hasil);
    }

    /**
     * Peminjaman langsung di meja petugas: tanpa pengajuan, langsung berstatus dipinjam.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_anggota' => ['required', 'integer', 'exists:anggota,id_anggota'],
            'kode_barcode' => ['required', 'array', 'min:1'],
            'kode_barcode.*' => ['required', 'string', 'distinct'],
            'lama_pinjam' => ['nullable', 'integer', Rule::in(config('perpustakaan.pilihan_lama_pinjam'))],
        ], [], [
            'id_anggota' => 'anggota',
            'kode_barcode' => 'barcode eksemplar',
            'kode_barcode.*' => 'barcode eksemplar',
            'lama_pinjam' => 'lama pinjam',
        ]);

        $petugas = $this->petugas($request);
        $lama = (int) ($data['lama_pinjam'] ?? config('perpustakaan.lama_pinjam_hari'));

        $peminjaman = DB::transaction(function () use ($data, $petugas, $lama) {
            $anggota = Anggota::lockForUpdate()->findOrFail($data['id_anggota']);

            if ($anggota->status_anggota !== 'aktif') {
                throw ValidationException::withMessages(['id_anggota' => 'Keanggotaan anggota ini tidak aktif.']);
            }

            $kuota = config('perpustakaan.kuota_pinjam');
            $sisa = $kuota - $anggota->kuotaTerpakai();
            if (count($data['kode_barcode']) > $sisa) {
                throw ValidationException::withMessages([
                    'kode_barcode' => "Melebihi kuota pinjam. Sisa kuota anggota ini {$sisa} dari {$kuota} buku.",
                ]);
            }

            $eksemplar = EksemplarBuku::query()
                ->whereIn('kode_barcode', $data['kode_barcode'])
                ->lockForUpdate()
                ->get()
                ->keyBy('kode_barcode');

            $idBukuDipilih = [];
            foreach ($data['kode_barcode'] as $kode) {
                $e = $eksemplar->get($kode);
                if (! $e) {
                    throw ValidationException::withMessages(['kode_barcode' => "Barcode {$kode} tidak ditemukan."]);
                }
                if ($e->status !== EksemplarBuku::STATUS_TERSEDIA) {
                    throw ValidationException::withMessages(['kode_barcode' => "Eksemplar {$kode} tidak tersedia (status: {$e->status})."]);
                }
                if (in_array($e->id_buku, $idBukuDipilih, true) || $anggota->sedangMemegangBuku($e->id_buku)) {
                    throw ValidationException::withMessages(['kode_barcode' => "Anggota hanya boleh meminjam satu eksemplar per judul ({$kode})."]);
                }
                $idBukuDipilih[] = $e->id_buku;
            }

            $peminjaman = Peminjaman::create([
                'id_anggota' => $anggota->id_anggota,
                'id_petugas' => $petugas->id_petugas,
                'tgl_pinjam' => today()->toDateString(),
                'tgl_jatuh_tempo' => today()->addDays($lama)->toDateString(),
                'status_pinjam' => Peminjaman::STATUS_DIPINJAM,
                'tgl_verifikasi' => now(),
            ]);
            $peminjaman->eksemplar()->attach($eksemplar->pluck('id_eksemplar'));
            EksemplarBuku::whereIn('id_eksemplar', $eksemplar->pluck('id_eksemplar'))
                ->update(['status' => EksemplarBuku::STATUS_DIPINJAM]);

            return $peminjaman;
        });

        return response()->json([
            'message' => 'Peminjaman berhasil dicatat.',
            'peminjaman' => $peminjaman->load(self::RELASI),
        ], 201);
    }

    /**
     * Setujui pengajuan: isi tanggal pinjam dan jatuh tempo, eksemplar menjadi dipinjam.
     */
    public function setujui(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'lama_pinjam' => ['nullable', 'integer', Rule::in(config('perpustakaan.pilihan_lama_pinjam'))],
        ], [], ['lama_pinjam' => 'lama pinjam']);

        $petugas = $this->petugas($request);
        $lama = (int) ($data['lama_pinjam'] ?? config('perpustakaan.lama_pinjam_hari'));

        $peminjaman = DB::transaction(function () use ($id, $petugas, $lama) {
            $peminjaman = $this->pengajuanTerkunci($id);

            $peminjaman->update([
                'id_petugas' => $petugas->id_petugas,
                'tgl_pinjam' => today()->toDateString(),
                'tgl_jatuh_tempo' => today()->addDays($lama)->toDateString(),
                'status_pinjam' => Peminjaman::STATUS_DIPINJAM,
                'tgl_verifikasi' => now(),
            ]);
            $peminjaman->eksemplar()->update(['status' => EksemplarBuku::STATUS_DIPINJAM]);

            $peminjaman->anggota->beriTahu(
                NotifikasiPerpustakaan::PINJAM_DISETUJUI,
                'Pengajuan pinjam disetujui',
                'Buku "'.$this->judulBuku($peminjaman).'" tercatat dipinjam. Jatuh tempo '
                    .$peminjaman->tgl_jatuh_tempo->format('d-m-Y').'. Ambil bukunya di meja petugas.',
            );

            return $peminjaman;
        });

        return response()->json([
            'message' => 'Pengajuan disetujui. Buku tercatat dipinjam.',
            'peminjaman' => $peminjaman->load(self::RELASI),
        ]);
    }

    /**
     * Tolak pengajuan dengan alasan; eksemplar yang ditahan dilepas kembali.
     */
    public function tolak(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:255'],
        ], [], ['alasan_penolakan' => 'alasan penolakan']);

        $petugas = $this->petugas($request);

        $peminjaman = DB::transaction(function () use ($id, $petugas, $data) {
            $peminjaman = $this->pengajuanTerkunci($id);

            $peminjaman->update([
                'id_petugas' => $petugas->id_petugas,
                'status_pinjam' => Peminjaman::STATUS_DITOLAK,
                'tgl_verifikasi' => now(),
                'alasan_penolakan' => $data['alasan_penolakan'],
            ]);
            $peminjaman->eksemplar->each->lepaskan();

            $peminjaman->anggota->beriTahu(
                NotifikasiPerpustakaan::PINJAM_DITOLAK,
                'Pengajuan pinjam ditolak',
                'Pengajuan untuk "'.$this->judulBuku($peminjaman).'" ditolak. Alasan: '.$data['alasan_penolakan'],
            );

            return $peminjaman;
        });

        return response()->json([
            'message' => 'Pengajuan ditolak.',
            'peminjaman' => $peminjaman->load(self::RELASI),
        ]);
    }

    /**
     * Pengembalian buku (SRS Proses 8 dan 9).
     *
     * Body (opsional): eksemplar = [{id_eksemplar, kondisi: baik|rusak|hilang}].
     * Eksemplar yang tidak disebut dianggap kembali dalam kondisi baik.
     *
     * Denda dihitung per buku:
     *   terlambat = jumlah_hari_terlambat x tarif per hari
     *   rusak / hilang = tarif tetap
     */
    public function kembalikan(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'eksemplar' => ['nullable', 'array'],
            'eksemplar.*.id_eksemplar' => ['required', 'integer', 'distinct'],
            'eksemplar.*.kondisi' => ['required', Rule::in(['baik', JenisDenda::RUSAK, JenisDenda::HILANG])],
        ], [], ['eksemplar.*.kondisi' => 'kondisi buku']);

        $petugas = $this->petugas($request);
        $kondisiPerEksemplar = collect($data['eksemplar'] ?? [])->pluck('kondisi', 'id_eksemplar');

        [$peminjaman, $denda] = DB::transaction(function () use ($id, $petugas, $kondisiPerEksemplar) {
            $peminjaman = Peminjaman::lockForUpdate()->findOrFail($id);

            if (! in_array($peminjaman->status_pinjam, self::SEDANG_DIPINJAM, true)) {
                throw ValidationException::withMessages([
                    'status_pinjam' => 'Transaksi ini tidak sedang dipinjam, jadi tidak bisa dikembalikan.',
                ]);
            }

            $eksemplar = $peminjaman->eksemplar()->lockForUpdate()->get();
            $asing = $kondisiPerEksemplar->keys()->diff($eksemplar->pluck('id_eksemplar'));
            if ($asing->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'eksemplar' => 'Ada eksemplar yang bukan bagian dari transaksi ini.',
                ]);
            }

            $tglKembali = today();
            $hariTerlambat = $peminjaman->hitungHariTerlambat($tglKembali);
            $jenis = JenisDenda::all()->keyBy('nama_jenis');

            $rekap = $eksemplar->countBy(fn (EksemplarBuku $e) => $kondisiPerEksemplar->get($e->id_eksemplar, 'baik'));
            $pengembalian = Pengembalian::create([
                'id_peminjaman' => $peminjaman->id_peminjaman,
                'id_petugas' => $petugas->id_petugas,
                'tgl_kembali' => $tglKembali->toDateString(),
                // Satu kondisi jika semua sama, selain itu rekap seperti "1 baik, 1 rusak".
                'kondisi_buku' => $rekap->count() === 1
                    ? $rekap->keys()->first()
                    : $rekap->map(fn ($jumlah, $kondisi) => "{$jumlah} {$kondisi}")->implode(', '),
            ]);

            $rincian = [];
            foreach ($eksemplar as $e) {
                $kondisi = $kondisiPerEksemplar->get($e->id_eksemplar, 'baik');

                if ($hariTerlambat > 0) {
                    $tarif = $jenis[JenisDenda::TERLAMBAT];
                    $rincian[] = [
                        'id_jenis_denda' => $tarif->id_jenis_denda,
                        'id_buku' => $e->id_buku,
                        'id_pengembalian' => $pengembalian->id_pengembalian,
                        'jumlah_hari_terlambat' => $hariTerlambat,
                        'nominal' => $hariTerlambat * (float) $tarif->tarif,
                        'keterangan' => "Terlambat {$hariTerlambat} hari ({$e->kode_barcode})",
                    ];
                }

                if ($kondisi === 'baik') {
                    $e->lepaskan();

                    continue;
                }

                $tarif = $jenis[$kondisi];
                $rincian[] = [
                    'id_jenis_denda' => $tarif->id_jenis_denda,
                    'id_buku' => $e->id_buku,
                    'id_pengembalian' => $pengembalian->id_pengembalian,
                    'jumlah_hari_terlambat' => 0,
                    'nominal' => (float) $tarif->tarif,
                    'keterangan' => ($kondisi === JenisDenda::RUSAK ? 'Buku rusak' : 'Buku hilang')." ({$e->kode_barcode})",
                ];

                // Eksemplar rusak atau hilang tidak kembali ke rak.
                $e->update($kondisi === JenisDenda::RUSAK
                    ? ['status' => EksemplarBuku::STATUS_RUSAK, 'kondisi' => 'rusak_berat']
                    : ['status' => EksemplarBuku::STATUS_HILANG]);
            }

            $denda = null;
            if ($rincian !== []) {
                $denda = Denda::create([
                    'id_anggota' => $peminjaman->id_anggota,
                    'id_petugas' => $petugas->id_petugas,
                    'tgl_denda' => $tglKembali->toDateString(),
                    'total_denda' => array_sum(array_column($rincian, 'nominal')),
                    'status_bayar' => Denda::BELUM,
                ]);
                $denda->detail()->createMany($rincian);

                $peminjaman->anggota->beriTahu(
                    NotifikasiPerpustakaan::DENDA_DIKENAKAN,
                    'Anda dikenai denda',
                    'Denda Rp '.number_format((float) $denda->total_denda, 0, ',', '.')
                        .' untuk pengembalian "'.$this->judulBuku($peminjaman).'". Bayar di meja petugas.',
                );
            }

            $peminjaman->update(['status_pinjam' => Peminjaman::STATUS_DIKEMBALIKAN]);

            return [$peminjaman, $denda];
        });

        return response()->json([
            'message' => $denda
                ? 'Pengembalian dicatat. Anggota dikenai denda.'
                : 'Pengembalian dicatat. Tidak ada denda.',
            'peminjaman' => $peminjaman->load(self::RELASI),
            'denda' => $denda?->load('detail.jenisDenda:id_jenis_denda,nama_jenis'),
        ]);
    }

    /** Mengambil pengajuan (status diajukan) sambil mengunci barisnya. */
    private function pengajuanTerkunci(int $id): Peminjaman
    {
        $peminjaman = Peminjaman::lockForUpdate()->findOrFail($id);

        if ($peminjaman->status_pinjam !== Peminjaman::STATUS_DIAJUKAN) {
            throw ValidationException::withMessages([
                'status_pinjam' => 'Pengajuan ini sudah diverifikasi sebelumnya.',
            ]);
        }

        return $peminjaman;
    }

    /** Judul buku dalam satu transaksi, dipisah koma (untuk teks notifikasi). */
    private function judulBuku(Peminjaman $peminjaman): string
    {
        return $peminjaman->eksemplar()->with('buku:id_buku,judul')->get()->pluck('buku.judul')->implode(', ');
    }

    private function petugas(Request $request): Petugas
    {
        $petugas = $request->user()->petugas;
        abort_if(! $petugas, 403, 'Data petugas tidak ditemukan.');

        return $petugas;
    }
}
