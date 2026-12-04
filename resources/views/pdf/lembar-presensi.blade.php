<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Lembar Presensi Peserta - {{ $event->nama_event }}</title>
    <style>
        @include("pdf.partials.administrasi-style")
        .metadata th { width: 18%; }
        .tabel-data td { vertical-align: middle; }
        .ttd-col { height: 27pt; color: #475569; }
        .sign-space { height: 36pt; }
        .pengesahan td { width: 50%; }
    </style>
</head>
<body>
    @include('pdf.partials.kop')

    <div class="judul-dokumen">
        <h1>Daftar Hadir Manual Peserta</h1>
        <p>{{ $event->nama_event }}</p>
    </div>

    <table class="metadata">
        <tr>
            <th scope="row">Sesi / Materi</th>
            <td colspan="3">Sesi {{ $sesi->urutan }} - {{ $sesi->nama_sesi }}</td>
        </tr>
        <tr>
            <th scope="row">Hari / Tanggal</th>
            <td>{{ ($sesi->waktu_mulai ?? $event->tanggal_mulai)?->translatedFormat('l, d F Y') ?? '-' }}</td>
            <th scope="row">Waktu Sesi</th>
            <td>{{ $sesi->waktu_mulai?->format('H:i') ?? substr($sesi->jam_mulai ?? '-', 0, 5) }} - {{ $sesi->waktu_selesai?->format('H:i') ?? substr($sesi->jam_selesai ?? '-', 0, 5) }} WIB</td>
        </tr>
        <tr>
            <th scope="row">Lokasi Acara</th>
            <td colspan="3">{{ $event->lokasi ?: 'Gedung Dakwah Muhammadiyah Karanganyar' }}</td>
        </tr>
    </table>

    <table class="tabel-data">
        <thead>
            <tr>
                <th style="width: 5%;">No.</th>
                <th>Nama Lengkap Peserta</th>
                <th style="width: 16%;">NBM / NIK</th>
                <th style="width: 16%;">Utusan / PCM / AUM</th>
                <th style="width: 19%;">Tanda Tangan</th>
                <th style="width: 10%;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($peserta as $index => $ep)
            <tr>
                <td class="tengah">{{ $index + 1 }}</td>
                <td>
                    <strong>{{ $ep->anggota->nama_lengkap }}</strong>
                    <div style="font-size: 7pt; color: #475569;">{{ $ep->anggota->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
                </td>
                <td class="tengah" style="font-family: monospace; font-size: 7pt;">
                    @if($ep->anggota->nbm)
                        <div>NBM: {{ $ep->anggota->nbm }}</div>
                    @endif
                    @if($ep->anggota->nik)
                        <div>{{ substr($ep->anggota->nik, 0, 6) }}...{{ substr($ep->anggota->nik, -4) }}</div>
                    @elseif(!$ep->anggota->nbm)
                        -
                    @endif
                </td>
                <td>{{ $ep->anggota->desa_kelurahan ? $ep->anggota->desa_kelurahan . ', ' : '' }}{{ $ep->anggota->kecamatan }}</td>
                <td class="ttd-col">{{ $index + 1 }}.</td>
                <td class="tengah" style="font-size: 7pt; color: #64748b;">
                    [ &nbsp; ] Hadir
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="tengah" style="padding: 20px; color: #94a3b8;">
                    Belum ada peserta yang didaftarkan pada event ini.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <table class="pengesahan">
        <tr>
            <td>
                Mengetahui,<br>
                <strong>Master of Training / Instruktur Sesi</strong>
                <div class="sign-space"></div>
                (_________________________________)
            </td>
            <td>
                Karanganyar, {{ now()->translatedFormat('d F Y') }}<br>
                <strong>Petugas Presensi / Panitia</strong>
                <div class="sign-space"></div>
                (_________________________________)
            </td>
        </tr>
    </table>
</body>
</html>
