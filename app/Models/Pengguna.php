<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Akun semua pengguna sistem (supertipe pada ERD).
 * Kolom role menentukan subtipe: anggota, petugas, atau kepala.
 */
class Pengguna extends Authenticatable
{
    use HasApiTokens, Notifiable;

    public const ROLE_ANGGOTA = 'anggota';

    public const ROLE_PETUGAS = 'petugas';

    public const ROLE_KEPALA = 'kepala';

    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    protected $fillable = [
        'nama',
        'jenis_kelamin',
        'alamat',
        'no_telp',
        'email',
        'username',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            // Kata sandi otomatis di-hash saat disimpan.
            'password' => 'hashed',
        ];
    }

    public function anggota(): HasOne
    {
        return $this->hasOne(Anggota::class, 'id_pengguna', 'id_pengguna');
    }

    public function petugas(): HasOne
    {
        return $this->hasOne(Petugas::class, 'id_pengguna', 'id_pengguna');
    }

    public function kepala(): HasOne
    {
        return $this->hasOne(Kepala::class, 'id_pengguna', 'id_pengguna');
    }
}
