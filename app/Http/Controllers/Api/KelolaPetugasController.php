<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Denda;
use App\Models\Laporan;
use App\Models\Pengembalian;
use App\Models\Pengguna;
use App\Models\Petugas;
use App\Models\SumbanganBuku;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Kelola data petugas dan hak aksesnya oleh Kepala Perpustakaan
 * (SRS Proses 1: tambah, edit, hapus, baca).
 *
 * Hak akses mengikuti role akun: membuat petugas berarti memberi akses
 * petugas, menghapusnya mencabut akses. Akun petugas hanya bisa dibuat di sini.
 */
class KelolaPetugasController extends Controller
{
    private const NAMA_KOLOM = [
        'jenis_kelamin' => 'jenis kelamin',
        'no_telp' => 'nomor telepon',
        'password' => 'kata sandi',
        'nip' => 'NIP',
        'tgl_bergabung' => 'tanggal bergabung',
    ];

    /**
     * Query string: q (nama, NIP, jabatan, email, username).
     */
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $daftar = Petugas::query()
            ->with('pengguna')
            ->when($q !== '', function (Builder $query) use ($q) {
                $query->where(function (Builder $w) use ($q) {
                    $w->where('nip', 'like', "%{$q}%")
                        ->orWhere('jabatan', 'like', "%{$q}%")
                        ->orWhereHas('pengguna', function (Builder $p) use ($q) {
                            $p->where('nama', 'like', "%{$q}%")
                                ->orWhere('email', 'like', "%{$q}%")
                                ->orWhere('username', 'like', "%{$q}%");
                        });
                });
            })
            ->withCount(['peminjaman', 'laporan'])
            ->orderBy('nip')
            ->get();

        return response()->json(['data' => $daftar]);
    }

    public function show(Petugas $petugas): JsonResponse
    {
        $petugas->load('pengguna')->loadCount(['peminjaman', 'laporan']);

        return response()->json($petugas);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            ...$this->aturan(),
            'password' => ['required', 'string', 'min:8'],
        ], [], self::NAMA_KOLOM);

        $petugas = DB::transaction(function () use ($data) {
            $pengguna = Pengguna::create([
                ...collect($data)->only(['nama', 'jenis_kelamin', 'alamat', 'no_telp', 'email', 'username', 'password'])->all(),
                'role' => Pengguna::ROLE_PETUGAS,
            ]);

            return $pengguna->petugas()->create(collect($data)->only(['nip', 'jabatan', 'tgl_bergabung'])->all());
        });

        return response()->json([
            'message' => 'Petugas ditambahkan. Akun bisa langsung dipakai login.',
            'petugas' => $petugas->load('pengguna'),
        ], 201);
    }

    /**
     * Ubah data petugas. Kata sandi boleh dikosongkan jika tidak ingin diganti;
     * jika diisi, petugas dikeluarkan dari semua perangkat.
     */
    public function update(Request $request, Petugas $petugas): JsonResponse
    {
        $data = $request->validate([
            ...$this->aturan($petugas),
            'password' => ['nullable', 'string', 'min:8'],
        ], [], self::NAMA_KOLOM);

        DB::transaction(function () use ($petugas, $data) {
            $dataPengguna = collect($data)->only(['nama', 'jenis_kelamin', 'alamat', 'no_telp', 'email', 'username'])->all();
            if (! empty($data['password'])) {
                $dataPengguna['password'] = $data['password'];
            }
            $petugas->pengguna->update($dataPengguna);
            $petugas->update(collect($data)->only(['nip', 'jabatan', 'tgl_bergabung'])->all());

            if (! empty($data['password'])) {
                $petugas->pengguna->tokens()->delete();
            }
        });

        return response()->json([
            'message' => 'Data petugas diperbarui.',
            'petugas' => $petugas->fresh('pengguna'),
        ]);
    }

    /**
     * Hapus petugas beserta akunnya (mencabut hak akses). Ditolak jika petugas
     * sudah punya riwayat transaksi, supaya catatan siapa yang melayani tidak hilang.
     */
    public function destroy(Petugas $petugas): JsonResponse
    {
        $id = $petugas->id_petugas;
        $punyaRiwayat = $petugas->peminjaman()->exists()
            || Pengembalian::where('id_petugas', $id)->exists()
            || Denda::where('id_petugas', $id)->exists()
            || SumbanganBuku::where('id_petugas', $id)->exists()
            || Laporan::where('id_petugas', $id)->exists();

        if ($punyaRiwayat) {
            throw ValidationException::withMessages([
                'petugas' => 'Petugas ini sudah punya riwayat transaksi atau laporan, jadi tidak bisa dihapus. Ganti kata sandinya untuk mencabut akses login.',
            ]);
        }

        DB::transaction(function () use ($petugas) {
            $pengguna = $petugas->pengguna;
            $pengguna->tokens()->delete();
            $pengguna->delete(); // data petugas ikut terhapus (cascade)
        });

        return response()->json(['message' => 'Petugas dan akunnya dihapus.']);
    }

    private function aturan(?Petugas $petugas = null): array
    {
        $idPengguna = $petugas?->id_pengguna;

        return [
            'nama' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'alamat' => ['required', 'string', 'max:255'],
            'no_telp' => ['required', 'string', 'max:15'],
            'email' => ['required', 'email', 'max:100', Rule::unique('pengguna', 'email')->ignore($idPengguna, 'id_pengguna')],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', Rule::unique('pengguna', 'username')->ignore($idPengguna, 'id_pengguna')],
            'nip' => ['required', 'string', 'max:20', Rule::unique('petugas_perpustakaan', 'nip')->ignore($petugas?->id_petugas, 'id_petugas')],
            'jabatan' => ['required', 'string', 'max:50'],
            'tgl_bergabung' => ['required', 'date'],
        ];
    }
}
