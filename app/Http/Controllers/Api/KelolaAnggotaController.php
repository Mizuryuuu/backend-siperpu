<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Denda;
use App\Models\Peminjaman;
use App\Models\Pengguna;
use App\Models\Reservasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Kelola data anggota oleh petugas (SRS Proses 3: tambah, edit, baca).
 * Tidak ada hapus: anggota yang berhenti dinonaktifkan lewat status_anggota,
 * supaya riwayat peminjaman dan dendanya tetap tersimpan.
 */
class KelolaAnggotaController extends Controller
{
    private const NAMA_KOLOM = [
        'jenis_kelamin' => 'jenis kelamin',
        'no_telp' => 'nomor telepon',
        'password' => 'kata sandi',
        'status_anggota' => 'status anggota',
    ];

    /**
     * Query string: q (nama, nomor anggota, email, username, telepon),
     * status (aktif | tidak_aktif), per_page (default 15, maksimal 50).
     */
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $perPage = min(max((int) $request->query('per_page', 15), 1), 50);

        $daftar = Anggota::query()
            ->with('pengguna')
            ->when(in_array($status, ['aktif', 'tidak_aktif'], true), fn (Builder $query) => $query->where('status_anggota', $status))
            ->when($q !== '', function (Builder $query) use ($q) {
                $query->where(function (Builder $w) use ($q) {
                    $w->where('no_anggota', 'like', "%{$q}%")
                        ->orWhereHas('pengguna', function (Builder $p) use ($q) {
                            $p->where('nama', 'like', "%{$q}%")
                                ->orWhere('email', 'like', "%{$q}%")
                                ->orWhere('username', 'like', "%{$q}%")
                                ->orWhere('no_telp', 'like', "%{$q}%");
                        });
                });
            })
            ->withSum(['denda as denda_tertunggak' => fn (Builder $d) => $d->where('status_bayar', Denda::BELUM)], 'total_denda')
            ->orderBy('no_anggota')
            ->paginate($perPage);

        $daftar->getCollection()->each(function (Anggota $a) {
            $a->setAttribute('kuota_terpakai', $a->kuotaTerpakai());
            $a->setAttribute('denda_tertunggak', (float) $a->denda_tertunggak);
        });

        return response()->json($daftar);
    }

    /**
     * Detail satu anggota beserta riwayat peminjaman, reservasi aktif, dan denda.
     */
    public function show(Anggota $anggota): JsonResponse
    {
        Peminjaman::tandaiTerlambat();

        $anggota->load([
            'pengguna',
            'peminjaman' => fn ($q) => $q->latest('id_peminjaman')->with(['eksemplar.buku:id_buku,judul', 'pengembalian']),
            'reservasi' => fn ($q) => $q->whereIn('status', Reservasi::STATUS_AKTIF)->with('buku:id_buku,judul'),
            'denda' => fn ($q) => $q->latest('id_denda'),
        ]);

        return response()->json([
            ...$anggota->toArray(),
            'kuota_terpakai' => $anggota->kuotaTerpakai(),
            'kuota_pinjam' => config('perpustakaan.kuota_pinjam'),
            'denda_tertunggak' => (float) $anggota->denda->where('status_bayar', Denda::BELUM)->sum('total_denda'),
        ]);
    }

    /**
     * Tambah anggota baru di meja petugas (akun login ikut dibuat).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            ...$this->aturanPengguna(),
            'password' => ['required', 'string', 'min:8'],
        ], [], self::NAMA_KOLOM);

        $anggota = DB::transaction(function () use ($data) {
            $pengguna = Pengguna::create([...$data, 'role' => Pengguna::ROLE_ANGGOTA]);

            return $pengguna->anggota()->create([
                'no_anggota' => Anggota::nomorBaru($pengguna),
                'tgl_daftar' => today()->toDateString(),
                'status_anggota' => 'aktif',
            ]);
        });

        return response()->json([
            'message' => "Anggota ditambahkan dengan nomor {$anggota->no_anggota}.",
            'anggota' => $anggota->load('pengguna'),
        ], 201);
    }

    /**
     * Ubah data anggota, termasuk menonaktifkan/mengaktifkan dan mengatur ulang kata sandi.
     * Kata sandi boleh dikosongkan jika tidak ingin diganti.
     */
    public function update(Request $request, Anggota $anggota): JsonResponse
    {
        $data = $request->validate([
            ...$this->aturanPengguna($anggota->id_pengguna),
            'status_anggota' => ['required', Rule::in(['aktif', 'tidak_aktif'])],
            'password' => ['nullable', 'string', 'min:8'],
        ], [], self::NAMA_KOLOM);

        DB::transaction(function () use ($anggota, $data) {
            $dataPengguna = collect($data)->except(['status_anggota', 'password'])->all();
            if (! empty($data['password'])) {
                $dataPengguna['password'] = $data['password'];
            }
            $anggota->pengguna->update($dataPengguna);
            $anggota->update(['status_anggota' => $data['status_anggota']]);

            // Anggota yang dinonaktifkan tidak boleh tetap login.
            if ($data['status_anggota'] === 'tidak_aktif') {
                $anggota->pengguna->tokens()->delete();
            }
        });

        return response()->json([
            'message' => 'Data anggota diperbarui.',
            'anggota' => $anggota->fresh('pengguna'),
        ]);
    }

    private function aturanPengguna(?int $abaikanId = null): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'alamat' => ['required', 'string', 'max:255'],
            'no_telp' => ['required', 'string', 'max:15'],
            'email' => ['required', 'email', 'max:100', Rule::unique('pengguna', 'email')->ignore($abaikanId, 'id_pengguna')],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', Rule::unique('pengguna', 'username')->ignore($abaikanId, 'id_pengguna')],
        ];
    }
}
