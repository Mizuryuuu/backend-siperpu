<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Laporan extends Model
{
    protected $table = 'laporan';

    protected $primaryKey = 'id_laporan';

    protected $fillable = [
        'id_petugas',
        'jenis_laporan',
        'periode_awal',
        'periode_akhir',
        'tgl_dibuat',
    ];

    protected function casts(): array
    {
        return [
            'periode_awal' => 'date:Y-m-d',
            'periode_akhir' => 'date:Y-m-d',
            'tgl_dibuat' => 'date:Y-m-d',
        ];
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'id_petugas', 'id_petugas');
    }
}
