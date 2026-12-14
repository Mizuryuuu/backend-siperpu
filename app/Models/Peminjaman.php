<?php

namespace App\Models;

use App\Notifications\NotifikasiPerpustakaan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Alur status: diajukan -> disetujui / ditolak -> dipinjam -> dikembalikan.
 * Status "terlambat" dipakai untuk pinjaman yang melewati tgl_jatuh_tempo.
 */
class Peminjaman extends Model
{
    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_DIPINJAM = 'dipinjam';

    public const STATUS_DIKEMBALIKAN = 'dikembalikan';

    public const STATUS_TERLAMBAT = 'terlambat';

    /** Status yang masih memakai kuota pinjam anggota. */
    public const STATUS_AKTIF = [
        self::STATUS_DIAJUKAN,
        self::STATUS_DISETUJUI,
        self::STATUS_DIPINJAM,
        self::STATUS_TERLAMBAT,
    ];

    protected $table = 'peminjaman';

    protected $primaryKey = 'id_peminjaman';

    protected $fillable = [
        'id_anggota',
        'id_petugas',
        'tgl_pinjam',
        'tgl_jatuh_tempo',
        'status_pinjam',
        'tgl_verifikasi',
        'alasan_penolakan',
    ];

    /** Ikut dikirim di setiap respons JSON. */
    protected $appends = ['hari_terlambat'];

    protected function casts(): array
    {
        return [
            'tgl_pinjam' => 'date:Y-m-d',
            'tgl_jatuh_tempo' => 'date:Y-m-d',
            'tgl_verifikasi' => 'datetime',
        ];
    }

    /**
     * Jumlah hari keterlambatan pinjaman yang masih berjalan, dihitung sampai hari ini.
     * Bernilai 0 untuk pinjaman yang belum jatuh tempo atau sudah selesai.
     */
    public function getHariTerlambatAttribute(): int
    {
        if (! in_array($this->status_pinjam, [self::STATUS_DIPINJAM, self::STATUS_TERLAMBAT], true)) {
            return 0;
        }

        return $this->hitungHariTerlambat(today());
    }

    /** Selisih hari antara tgl_jatuh_tempo dan tanggal yang diberikan (minimal 0). */
    public function hitungHariTerlambat(\DateTimeInterface $sampai): int
    {
        if (! $this->tgl_jatuh_tempo) {
            return 0;
        }

        return (int) max(0, $this->tgl_jatuh_tempo->copy()->startOfDay()->diffInDays($sampai));
    }

    /**
     * Mengubah status "dipinjam" menjadi "terlambat" untuk pinjaman yang sudah
     * melewati jatuh tempo. Dipanggil sebelum menampilkan daftar pinjaman,
     * supaya tidak perlu penjadwal (cron).
     */
    public static function tandaiTerlambat(): void
    {
        $baruTerlambat = static::query()
            ->where('status_pinjam', self::STATUS_DIPINJAM)
            ->whereDate('tgl_jatuh_tempo', '<', today()->toDateString())
            ->with(['anggota.pengguna', 'eksemplar.buku:id_buku,judul'])
            ->get();

        foreach ($baruTerlambat as $peminjaman) {
            // Update bersyarat: jika permintaan lain sudah mengubahnya duluan, notifikasi tidak dobel.
            $berubah = static::whereKey($peminjaman->getKey())
                ->where('status_pinjam', self::STATUS_DIPINJAM)
                ->update(['status_pinjam' => self::STATUS_TERLAMBAT]);

            if ($berubah) {
                $judul = $peminjaman->eksemplar->pluck('buku.judul')->implode(', ');
                $peminjaman->anggota?->beriTahu(
                    NotifikasiPerpustakaan::PINJAM_TERLAMBAT,
                    'Pinjaman terlambat',
                    "Buku \"{$judul}\" sudah melewati jatuh tempo {$peminjaman->tgl_jatuh_tempo->format('d-m-Y')}. Segera kembalikan; denda Rp 5.000 per hari per buku.",
                );
            }
        }
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class, 'id_anggota', 'id_anggota');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'id_petugas', 'id_petugas');
    }

    /** Eksemplar yang dipinjam pada transaksi ini (lewat tabel detail_peminjaman). */
    public function eksemplar(): BelongsToMany
    {
        return $this->belongsToMany(EksemplarBuku::class, 'detail_peminjaman', 'id_peminjaman', 'id_eksemplar');
    }

    public function pengembalian(): HasOne
    {
        return $this->hasOne(Pengembalian::class, 'id_peminjaman', 'id_peminjaman');
    }
}
