<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pengguna yang login mengubah data dirinya sendiri (SRS Proses 2:
 * anggota mengedit dan membaca datanya; berlaku juga untuk petugas dan kepala).
 * Membaca data diri memakai GET /api/me.
 */
class ProfilController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $pengguna = $request->user();

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'alamat' => ['required', 'string', 'max:255'],
            'no_telp' => ['required', 'string', 'max:15'],
            'email' => ['required', 'email', 'max:100', Rule::unique('pengguna', 'email')->ignore($pengguna->id_pengguna, 'id_pengguna')],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', Rule::unique('pengguna', 'username')->ignore($pengguna->id_pengguna, 'id_pengguna')],
        ], [], self::NAMA_KOLOM);

        $pengguna->update($data);

        return response()->json([
            'message' => 'Data diri diperbarui.',
            'pengguna' => $pengguna->load($pengguna->role),
        ]);
    }

    /**
     * Ganti kata sandi. Token lain milik akun ini dicabut supaya sesi di perangkat lain keluar.
     */
    public function gantiPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], self::NAMA_KOLOM);

        $pengguna = $request->user();

        if (! Hash::check($data['password_lama'], $pengguna->password)) {
            throw ValidationException::withMessages(['password_lama' => 'Kata sandi lama salah.']);
        }

        $pengguna->update(['password' => $data['password']]);
        $pengguna->tokens()->where('id', '!=', $pengguna->currentAccessToken()->id)->delete();

        return response()->json(['message' => 'Kata sandi berhasil diganti.']);
    }

    private const NAMA_KOLOM = [
        'jenis_kelamin' => 'jenis kelamin',
        'no_telp' => 'nomor telepon',
        'password_lama' => 'kata sandi lama',
        'password' => 'kata sandi baru',
    ];
}
