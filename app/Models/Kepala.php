<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kepala extends Model
{
    protected $table = 'kepala_perpustakaan';

    protected $primaryKey = 'id_kepala';

    protected $fillable = [
        'id_pengguna',
        'nip',
        'periode_mulai',
        'periode_selesai',
    ];

    protected function casts(): array
    {
        return [
            'periode_mulai' => 'date:Y-m-d',
            'periode_selesai' => 'date:Y-m-d',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }
}
