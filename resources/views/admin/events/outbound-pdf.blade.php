<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Kelompok Outbound - {{ $event->nama_event }}</title>
    <style>
        @include("pdf.partials.administrasi-style")
        .metadata th { width: 19%; }
        .tabel-data th { text-align: left; }
        .tabel-data th.tengah { text-align: center; }
        .tabel-data td { height: 20pt; vertical-align: middle; }
        .tabel-data thead .nama-kelompok th { border-top: 1pt solid #005c8a; background: #fff; padding: 6pt; font-size: 9pt; }
        .nama-kelompok .jumlah { text-align: right; font-weight: normal; }
    </style>
</head>
<body>

    @include('pdf.partials.kop')

    <div class="judul-dokumen">
        <h1>Daftar Pembagian Kelompok Outbound</h1>
        <p>{{ $event->nama_event }}</p>
    </div>

    <table class="metadata">
        <tr>
            <th scope="row">Lokasi</th><td>{{ $event->lokasi ?: '-' }}</td>
            <th scope="row">Dicetak</th><td>{{ now()->translatedFormat('d F Y, H:i') }} WIB</td>
        </tr>
    </table>

    @forelse($kelompoks as $k)
        <table class="tabel-data">
            <thead>
                <tr class="nama-kelompok">
                    <th colspan="4">Kelompok {{ $k->nomor }} - {{ $k->nama_kelompok }}</th>
                    <th colspan="2" class="jumlah">{{ $k->peserta->count() }} anggota</th>
                </tr>
                <tr>
                    <th style="width: 6%; text-align: center;">No</th>
                    <th style="width: 12%; text-align: center;">No. Peserta</th>
                    <th>Nama Lengkap Kader</th>
                    <th style="width: 9%; text-align: center;">L/P</th>
                    <th style="width: 21%;">Cabang (PCM) / Asal</th>
                    <th style="width: 19%; text-align: center;">Tanda Tangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($k->peserta as $idx => $p)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td style="text-align: center; font-weight: bold;">{{ sprintf('%03d', $p->id) }}</td>
                    <td><b>{{ $p->anggota->nama_lengkap }}</b></td>
                    <td style="text-align: center;">{{ $p->anggota->jenis_kelamin === 'L' ? 'L' : 'P' }}</td>
                    <td>{{ $p->anggota->pcm ?: ($p->anggota->kecamatan ?: '-') }}</td>
                    <td>&nbsp;</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: #94a3b8;">Belum ada anggota pada kelompok ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    @empty
    <div class="kosong">
        Pembagian kelompok outbound belum tersedia.
    </div>
    @endforelse

</body>
</html>
