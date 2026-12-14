<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notifikasi di dalam aplikasi (tanpa email/WhatsApp), disimpan di tabel
 * notifications lewat channel "database" bawaan Laravel.
 *
 * Contoh pemakaian:
 *   $pengguna->notify(new NotifikasiPerpustakaan('pinjam_disetujui', 'Pengajuan disetujui', '...'));
 */
class NotifikasiPerpustakaan extends Notification
{
    // Jenis notifikasi, dipakai frontend untuk memilih ikon/warna.
    public const PINJAM_DISETUJUI = 'pinjam_disetujui';

    public const PINJAM_DITOLAK = 'pinjam_ditolak';

    public const PINJAM_TERLAMBAT = 'pinjam_terlambat';

    public const RESERVASI_SIAP = 'reservasi_siap';

    public const RESERVASI_KEDALUWARSA = 'reservasi_kedaluwarsa';

    public const DENDA_DIKENAKAN = 'denda_dikenakan';

    public const DENDA_LUNAS = 'denda_lunas';

    public const SUMBANGAN_DISETUJUI = 'sumbangan_disetujui';

    public const SUMBANGAN_DITOLAK = 'sumbangan_ditolak';

    public function __construct(
        public string $jenis,
        public string $judul,
        public string $pesan,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'jenis' => $this->jenis,
            'judul' => $this->judul,
            'pesan' => $this->pesan,
        ];
    }
}
