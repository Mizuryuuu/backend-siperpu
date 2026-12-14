<?php

namespace App\Models;

use App\Notifications\NotifikasiPerpustakaan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Satu eksemplar fisik dari sebuah buku.
 */
class EksemplarBuku extends Model
{
    public const STATUS_TERSEDIA = 'tersedia';

    public const STATUS_DIPINJAM = 'dipinjam';

    public const STATUS_DITAHAN = 'ditahan';   // ditahan untuk pengajuan pinjam atau reservasi

    public const STATUS_RUSAK = 'rusak';

    public const STATUS_HILANG = 'hilang';

    protected $table = 'eksemplar_buku';

    protected $primaryKey = 'id_eksemplar';

    protected $fillable = [
        'id_buku',
        'kode_barcode',
        'kondisi',
        'status',
        'lokasi_rak',
    ];

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class, 'id_buku', 'id_buku');
    }

    public function peminjaman(): BelongsToMany
    {
        return $this->belongsToMany(Peminjaman::class, 'detail_peminjaman', 'id_eksemplar', 'id_peminjaman');
    }

    /**
     * Melepas eksemplar yang selesai dipinjam atau batal ditahan.
     * Jika ada anggota yang mengantre reservasi buku ini, eksemplar langsung
     * ditahan untuk antrean pertama; jika tidak, kembali tersedia di rak.
     * Panggil di dalam DB::transaction.
     */
    public function lepaskan(): void
    {
        $antrean = Reservasi::query()
            ->where('id_buku', $this->id_buku)
            ->where('status', Reservasi::STATUS_MENGANTRE)
            ->orderBy('tgl_reservasi')
            ->orderBy('id_reservasi')
            ->lockForUpdate()
            ->first();

        if (! $antrean) {
            $this->update(['status' => self::STATUS_TERSEDIA]);

            return;
        }

        $antrean->update([
            'status' => Reservasi::STATUS_SIAP_DIAMBIL,
            'id_eksemplar' => $this->id_eksemplar,
            'batas_ambil' => now()->addHours(config('perpustakaan.masa_tahan_reservasi_jam')),
        ]);
        $this->update(['status' => self::STATUS_DITAHAN]);

        $antrean->anggota?->beriTahu(
            NotifikasiPerpustakaan::RESERVASI_SIAP,
            'Buku reservasi siap diambil',
            "Buku \"{$this->buku?->judul}\" ({$this->kode_barcode}) sudah ditahan untuk Anda. Ambil di meja petugas sebelum {$antrean->batas_ambil->format('d-m-Y H:i')}.",
        );
    }
}
