<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Petugas extends Model
{
    protected $table = 'petugas_perpustakaan';

    protected $primaryKey = 'id_petugas';

    protected $fillable = [
        'id_pengguna',
        'nip',
        'jabatan',
        'tgl_bergabung',
    ];

    protected function casts(): array
    {
        return [
            'tgl_bergabung' => 'date:Y-m-d',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'id_petugas', 'id_petugas');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'id_petugas', 'id_petugas');
    }
}
