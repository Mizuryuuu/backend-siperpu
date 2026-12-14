<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Denda;
use App\Notifications\NotifikasiPerpustakaan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Denda dan pembayaran (SRS Proses 6 dan 7).
 * Denda dibuat otomatis saat pengembalian (SirkulasiController::kembalikan);
 * di sini hanya menampilkan dan melunasi.
 */
class DendaController extends Controller
{
    public const METODE = ['tunai', 'qris', 'va'];

    private const RELASI = [
        'detail.jenisDenda:id_jenis_denda,nama_jenis',
        'detail.buku:id_buku,judul',
    ];

    /**
     * Denda milik anggota yang login, yang belum lunas di atas.
     */
    public function milikAnggota(Request $request): JsonResponse
    {
        $anggota = $request->user()->anggota;
        abort_if(! $anggota, 404, 'Data keanggotaan tidak ditemukan.');

        $denda = Denda::query()
            ->where('id_anggota', $anggota->id_anggota)
            ->with(self::RELASI)
            ->orderByRaw('status_bayar = ? desc', [Denda::BELUM])
            ->latest('id_denda')
            ->get();

        return response()->json([
            'data' => $denda,
            'total_tertunggak' => (float) $denda->where('status_bayar', Denda::BELUM)->sum('total_denda'),
        ]);
    }

    /**
     * Daftar denda semua anggota untuk petugas.
     *
     * Query string:
     *   status    belum | lunas
     *   q         nama atau nomor anggota
     *   per_page  default 15, maksimal 50
     */
    public function index(Request $request): JsonResponse
    {
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));
        $perPage = min(max((int) $request->query('per_page', 15), 1), 50);

        $daftar = Denda::query()
            ->when(in_array($status, [Denda::BELUM, Denda::LUNAS], true), fn (Builder $query) => $query->where('status_bayar', $status))
            ->when($q !== '', function (Builder $query) use ($q) {
                $query->whereHas('anggota', function (Builder $a) use ($q) {
                    $a->where('no_anggota', 'like', "%{$q}%")
                        ->orWhereHas('pengguna', fn (Builder $p) => $p->where('nama', 'like', "%{$q}%"));
                });
            })
            ->with([...self::RELASI, 'anggota.pengguna:id_pengguna,nama'])
            ->orderByRaw('status_bayar = ? desc', [Denda::BELUM])
            ->latest('id_denda')
            ->paginate($perPage);

        return response()->json([
            ...$daftar->toArray(),
            'ringkasan' => [
                'belum_lunas' => (float) Denda::where('status_bayar', Denda::BELUM)->sum('total_denda'),
                'terkumpul' => (float) Denda::where('status_bayar', Denda::LUNAS)->sum('total_denda'),
            ],
        ]);
    }

    /**
     * Pelunasan denda. Tunai: uang_diterima wajib dan tidak boleh kurang dari
     * total; kembalian dihitung di sini. QRIS dan VA hanya dicatat sebagai
     * label metode (tanpa integrasi pembayaran), dianggap dibayar pas.
     */
    public function bayar(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'metode_bayar' => ['required', Rule::in(self::METODE)],
            'uang_diterima' => ['nullable', 'required_if:metode_bayar,tunai', 'numeric', 'min:0'],
        ], [
            'uang_diterima.required_if' => 'Uang diterima wajib diisi untuk pembayaran tunai.',
        ], [
            'metode_bayar' => 'metode bayar',
            'uang_diterima' => 'uang diterima',
        ]);

        $denda = DB::transaction(function () use ($id, $data) {
            $denda = Denda::lockForUpdate()->findOrFail($id);

            if ($denda->status_bayar === Denda::LUNAS) {
                throw ValidationException::withMessages(['status_bayar' => 'Denda ini sudah lunas.']);
            }

            $total = (float) $denda->total_denda;
            $diterima = $data['metode_bayar'] === 'tunai' ? (float) $data['uang_diterima'] : $total;

            if ($diterima < $total) {
                throw ValidationException::withMessages([
                    'uang_diterima' => 'Uang diterima kurang dari total denda.',
                ]);
            }

            $denda->update([
                'status_bayar' => Denda::LUNAS,
                'tgl_bayar' => today()->toDateString(),
                'metode_bayar' => $data['metode_bayar'],
                'uang_diterima' => $diterima,
            ]);

            $denda->anggota?->beriTahu(
                NotifikasiPerpustakaan::DENDA_LUNAS,
                'Denda lunas',
                'Pembayaran denda Rp '.number_format($total, 0, ',', '.').' sudah diterima. Terima kasih.',
            );

            return $denda;
        });

        return response()->json([
            'message' => 'Pembayaran denda dicatat. Status lunas.',
            'denda' => $denda->load([...self::RELASI, 'anggota.pengguna:id_pengguna,nama']),
            'kembalian' => (float) $denda->uang_diterima - (float) $denda->total_denda,
        ]);
    }
}
