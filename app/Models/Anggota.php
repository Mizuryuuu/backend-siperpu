<?php

namespace App\Models;

use App\Notifications\NotifikasiPerpustakaan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Anggota extends Model
{
    protected $table = 'anggota';

    protected $primaryKey = 'id_anggota';

    protected $fillable = [
        'id_pengguna',
        'no_anggota',
        'tgl_daftar',
        'status_anggota',
    ];

    protected function casts(): array
    {
        return [
            'tgl_daftar' => 'date:Y-m-d',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'id_anggota', 'id_anggota');
    }

    /**
     * Nomor anggota untuk akun baru: AG-<tahun>-<id pengguna 4 digit>.
     */
    public static function nomorBaru(Pengguna $pengguna): string
    {
        return 'AG-'.now()->format('Y').'-'.str_pad((string) $pengguna->id_pengguna, 4, '0', STR_PAD_LEFT);
    }

    /** Kirim notifikasi di dalam aplikasi ke akun anggota ini. */
    public function beriTahu(string $jenis, string $judul, string $pesan): void
    {
        $this->pengguna?->notify(new NotifikasiPerpustakaan($jenis, $judul, $pesan));
    }

    /**
     * Jumlah buku (eksemplar) yang sedang memakai kuota pinjam:
     * yang diajukan, disetujui, dipinjam, maupun terlambat.
     */
    public function kuotaTerpakai(): int
    {
        return (int) $this->peminjaman()
            ->whereIn('status_pinjam', Peminjaman::STATUS_AKTIF)
            ->withCount('eksemplar')
            ->get()
            ->sum('eksemplar_count');
    }

    /** Apakah anggota masih memegang (atau mengajukan) eksemplar dari buku ini. */
    public function sedangMemegangBuku(int $idBuku): bool
    {
        return $this->peminjaman()
            ->whereIn('status_pinjam', Peminjaman::STATUS_AKTIF)
            ->whereHas('eksemplar', fn ($e) => $e->where('eksemplar_buku.id_buku', $idBuku))
            ->exists();
    }

    public function denda(): HasMany
    {
        return $this->hasMany(Denda::class, 'id_anggota', 'id_anggota');
    }

    public function reservasi(): HasMany
    {
        return $this->hasMany(Reservasi::class, 'id_anggota', 'id_anggota');
    }

    public function sumbangan(): HasMany
    {
        return $this->hasMany(SumbanganBuku::class, 'id_anggota', 'id_anggota');
    }
}
