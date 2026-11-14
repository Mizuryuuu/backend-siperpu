<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Buku extends Model
{
    protected $table = 'buku';

    protected $primaryKey = 'id_buku';

    protected $fillable = [
        'judul',
        'pengarang',
        'penerbit',
        'tahun_terbit',
        'isbn',
        'kategori',
        'lokasi_rak',
        'nomor_panggil',
        'bahasa',
        'jumlah_halaman',
        'cover',
        'sinopsis',
    ];

    public function eksemplar(): HasMany
    {
        return $this->hasMany(EksemplarBuku::class, 'id_buku', 'id_buku');
    }

    public function reservasi(): HasMany
    {
        return $this->hasMany(Reservasi::class, 'id_buku', 'id_buku');
    }

    /**
     * Menambah eksemplar baru (kondisi baik) dengan barcode
     * BK-<id buku 3 digit>-<nomor urut 2 digit>, melanjutkan nomor terakhir.
     * Eksemplar baru langsung ditahan untuk antrean reservasi jika ada,
     * selain itu tersedia di rak. Panggil di dalam DB::transaction.
     */
    public function tambahEksemplar(int $jumlah, ?string $lokasiRak = null): void
    {
        $awalan = sprintf('BK-%03d-', $this->id_buku);

        $terakhir = (int) $this->eksemplar()
            ->where('kode_barcode', 'like', $awalan.'%')
            ->lockForUpdate()
            ->pluck('kode_barcode')
            ->map(fn (string $kode) => (int) substr($kode, strlen($awalan)))
            ->max();

        for ($n = 1; $n <= $jumlah; $n++) {
            $this->eksemplar()->create([
                'kode_barcode' => $awalan.sprintf('%02d', $terakhir + $n),
                'kondisi' => 'baik',
                'status' => EksemplarBuku::STATUS_TERSEDIA,
                'lokasi_rak' => $lokasiRak ?? $this->lokasi_rak,
            ])->lepaskan();
        }
    }

    /**
     * Menambahkan kolom hitungan total_eksemplar dan stok.
     * Stok tidak disimpan di tabel buku, tetapi dihitung dari jumlah
     * eksemplar yang berstatus "tersedia".
     */
    public function scopeDenganStok(Builder $query): Builder
    {
        return $query->withCount([
            'eksemplar as total_eksemplar',
            'eksemplar as stok' => fn (Builder $q) => $q->where('status', EksemplarBuku::STATUS_TERSEDIA),
        ]);
    }
}
