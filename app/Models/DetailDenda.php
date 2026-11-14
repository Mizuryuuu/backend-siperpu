<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailDenda extends Model
{
    protected $table = 'detail_denda';

    protected $primaryKey = 'id_detail_denda';

    protected $fillable = [
        'id_denda',
        'id_jenis_denda',
        'id_buku',
        'id_pengembalian',
        'jumlah_hari_terlambat',
        'nominal',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
        ];
    }

    public function denda(): BelongsTo
    {
        return $this->belongsTo(Denda::class, 'id_denda', 'id_denda');
    }

    public function jenisDenda(): BelongsTo
    {
        return $this->belongsTo(JenisDenda::class, 'id_jenis_denda', 'id_jenis_denda');
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class, 'id_buku', 'id_buku');
    }

    public function pengembalian(): BelongsTo
    {
        return $this->belongsTo(Pengembalian::class, 'id_pengembalian', 'id_pengembalian');
    }
}
