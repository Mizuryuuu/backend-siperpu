<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .meta { color: #475569; margin-bottom: 16px; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; margin-bottom: 16px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #eef3fb; }
        h3 { font-size: 13px; margin-top: 14px; margin-bottom: 4px; }
    </style>
</head>
<body>
    <h1>SIPERPU — Laporan {{ ucfirst($laporan->jenis_laporan) }}</h1>
    <div class="meta">
        Periode: {{ $laporan->periode_awal->format('d/m/Y') }} s.d. {{ $laporan->periode_akhir->format('d/m/Y') }} |
        Tanggal Dibuat: {{ $laporan->tgl_dibuat?->format('d/m/Y') ?? '-' }} |
        Pembuat: {{ $laporan->petugas->pengguna->nama ?? 'Kepala Perpustakaan' }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Indikator</th>
                <th>Nilai</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($isi as $kunci => $nilai)
                @if (is_scalar($nilai))
                    <tr>
                        <td>{{ ucwords(str_replace('_', ' ', $kunci)) }}</td>
                        <td>
                            @if (str_contains($kunci, 'nominal'))
                                Rp {{ number_format((float) $nilai, 0, ',', '.') }}
                            @else
                                {{ $nilai }}
                            @endif
                        </td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    @if (!empty($isi['buku_terpopuler']))
        <h3>Buku Terpopuler</h3>
        <table>
            <thead><tr><th>Judul</th><th>Jumlah Pinjam</th></tr></thead>
            <tbody>
                @foreach ($isi['buku_terpopuler'] as $item)
                    <tr><td>{{ $item->judul }}</td><td>{{ $item->jumlah }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (!empty($isi['peminjam_teraktif']))
        <h3>Peminjam Teraktif</h3>
        <table>
            <thead><tr><th>No. Anggota</th><th>Nama</th><th>Transaksi</th></tr></thead>
            <tbody>
                @foreach ($isi['peminjam_teraktif'] as $item)
                    <tr><td>{{ $item->no_anggota }}</td><td>{{ $item->nama }}</td><td>{{ $item->jumlah_transaksi }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>