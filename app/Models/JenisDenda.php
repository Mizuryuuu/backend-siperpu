<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisDenda extends Model
{
    public const TERLAMBAT = 'terlambat';

    public const RUSAK = 'rusak';

    public const HILANG = 'hilang';

    protected $table = 'jenis_denda';

    protected $primaryKey = 'id_jenis_denda';

    protected $fillable = [
        'nama_jenis',
        'tipe_hitung',   // per_hari atau tetap
        'tarif',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tarif' => 'decimal:2',
        ];
    }
}
