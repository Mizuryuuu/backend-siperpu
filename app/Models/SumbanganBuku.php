<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SumbanganBuku extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    protected $table = 'sumbangan_buku';

    protected $primaryKey = 'id_sumbangan';

    protected $fillable = [
        'id_anggota',
        'id_buku',
        'id_petugas',
        'nama_donatur',
        'judul',
        'pengarang',
        'jumlah',
        'tgl_sumbangan',
        'status',
        'tgl_verifikasi',
        'alasan_penolakan',
    ];

    protected function casts(): array
    {
        return [
            'tgl_sumbangan' => 'date:Y-m-d',
            'tgl_verifikasi' => 'datetime',
        ];
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class, 'id_anggota', 'id_anggota');
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class, 'id_buku', 'id_buku');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'id_petugas', 'id_petugas');
    }
}
