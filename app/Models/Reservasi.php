<?php

namespace App\Models;

use App\Notifications\NotifikasiPerpustakaan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Reservasi extends Model
{
    public const STATUS_MENGANTRE = 'mengantre';

    public const STATUS_SIAP_DIAMBIL = 'siap_diambil';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_KEDALUWARSA = 'kedaluwarsa';

    protected $table = 'reservasi';

    protected $primaryKey = 'id_reservasi';

    protected $fillable = [
        'id_anggota',
        'id_buku',
        'id_eksemplar',
        'tgl_reservasi',
        'status',
        'batas_ambil',
    ];

    protected function casts(): array
    {
        return [
            'tgl_reservasi' => 'datetime',
            'batas_ambil' => 'datetime',
        ];
    }

    /** Status yang masih berjalan (belum selesai atau kedaluwarsa). */
    public const STATUS_AKTIF = [self::STATUS_MENGANTRE, self::STATUS_SIAP_DIAMBIL];

    /**
     * Menandai reservasi "siap_diambil" yang melewati batas_ambil sebagai
     * kedaluwarsa, lalu melepas eksemplarnya (ke antrean berikutnya atau ke rak).
     * Dipanggil sebelum data stok/reservasi ditampilkan, supaya tidak perlu
     * penjadwal (cron).
     */
    public static function prosesKedaluwarsa(): void
    {
        $adaYangLewat = static::query()
            ->where('status', self::STATUS_SIAP_DIAMBIL)
            ->where('batas_ambil', '<', now())
            ->exists();

        if (! $adaYangLewat) {
            return;
        }

        DB::transaction(function () {
            $lewat = static::query()
                ->where('status', self::STATUS_SIAP_DIAMBIL)
                ->where('batas_ambil', '<', now())
                ->orderBy('id_reservasi')
                ->lockForUpdate()
                ->get();

            foreach ($lewat as $reservasi) {
                $reservasi->update(['status' => self::STATUS_KEDALUWARSA]);
                $reservasi->anggota?->beriTahu(
                    NotifikasiPerpustakaan::RESERVASI_KEDALUWARSA,
                    'Reservasi kedaluwarsa',
                    "Buku \"{$reservasi->buku?->judul}\" tidak diambil sampai batas waktu, jadi diberikan ke antrean berikutnya.",
                );
                $reservasi->eksemplar?->lepaskan();
            }
        });
    }

    /** Urutan dalam antrean buku ini (1 = paling depan). Hanya bermakna untuk status mengantre. */
    public function posisiAntrean(): int
    {
        return static::query()
            ->where('id_buku', $this->id_buku)
            ->where('status', self::STATUS_MENGANTRE)
            ->where(function ($q) {
                $q->where('tgl_reservasi', '<', $this->tgl_reservasi)
                    ->orWhere(function ($s) {
                        $s->where('tgl_reservasi', $this->tgl_reservasi)->where('id_reservasi', '<', $this->id_reservasi);
                    });
            })
            ->count() + 1;
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class, 'id_anggota', 'id_anggota');
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class, 'id_buku', 'id_buku');
    }

    public function eksemplar(): BelongsTo
    {
        return $this->belongsTo(EksemplarBuku::class, 'id_eksemplar', 'id_eksemplar');
    }
}
