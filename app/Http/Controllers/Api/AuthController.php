<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Pendaftaran mandiri anggota (SRS Proses 2).
     * Akun petugas dan kepala tidak dibuat lewat endpoint ini.
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'alamat' => ['required', 'string', 'max:255'],
            'no_telp' => ['required', 'string', 'max:15'],
            'email' => ['required', 'email', 'max:100', 'unique:pengguna,email'],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', 'unique:pengguna,username'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $pengguna = DB::transaction(function () use ($data) {
            $pengguna = Pengguna::create([
                ...$data,
                'role' => Pengguna::ROLE_ANGGOTA,
            ]);

            $pengguna->anggota()->create([
                'no_anggota' => Anggota::nomorBaru($pengguna),
                'tgl_daftar' => now()->toDateString(),
                'status_anggota' => 'aktif',
            ]);

            return $pengguna;
        });

        return response()->json($this->dataLogin($pengguna), 201);
    }

    /**
     * Login dengan email ATAU username, lalu mengembalikan token Sanctum.
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $pengguna = Pengguna::query()
            ->where('email', $data['login'])
            ->orWhere('username', $data['login'])
            ->first();

        if (! $pengguna || ! Hash::check($data['password'], $pengguna->password)) {
            throw ValidationException::withMessages([
                'login' => ['Email/username atau kata sandi salah.'],
            ]);
        }

        if ($pengguna->role === Pengguna::ROLE_ANGGOTA && $pengguna->anggota?->status_anggota === 'tidak_aktif') {
            throw ValidationException::withMessages([
                'login' => ['Keanggotaan Anda tidak aktif. Hubungi petugas perpustakaan.'],
            ]);
        }

        return response()->json($this->dataLogin($pengguna));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil logout.']);
    }

    /**
     * Data pengguna yang sedang login beserta profil sesuai role-nya.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'pengguna' => $this->denganProfil($request->user()),
        ]);
    }

    private function dataLogin(Pengguna $pengguna): array
    {
        return [
            'token' => $pengguna->createToken('web')->plainTextToken,
            'pengguna' => $this->denganProfil($pengguna),
        ];
    }

    private function denganProfil(Pengguna $pengguna): Pengguna
    {
        // Nama relasi sama dengan nilai role: anggota, petugas, kepala.
        return $pengguna->load($pengguna->role);
    }
}
