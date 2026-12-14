<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Denda extends Model
{
    public const BELUM = 'belum';

    public const LUNAS = 'lunas';

    protected $table = 'denda';

    protected $primaryKey = 'id_denda';

    protected $fillable = [
        'id_anggota',
        'id_petugas',
        'tgl_denda',
        'total_denda',
        'status_bayar',
        'tgl_bayar',
        'metode_bayar',
        'uang_diterima',
    ];

    protected function casts(): array
    {
        return [
            'tgl_denda' => 'date:Y-m-d',
            'tgl_bayar' => 'date:Y-m-d',
            'total_denda' => 'decimal:2',
            'uang_diterima' => 'decimal:2',
        ];
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class, 'id_anggota', 'id_anggota');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'id_petugas', 'id_petugas');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailDenda::class, 'id_denda', 'id_denda');
    }
}
