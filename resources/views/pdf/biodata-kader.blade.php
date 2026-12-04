<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Biodata Kader - {{ $anggota->nama_lengkap }}</title>
    <style>
        @include('pdf.partials.administrasi-style')
        body { font-size: 8pt; line-height: 1.3; }
        .profil { border-bottom: .5pt solid #cbd5e1; margin-bottom: 8pt; }
        .profil td { vertical-align: middle; padding: 0 0 7pt; }
        .profil .foto-kader { width: 64pt; }
        .foto-kader img { width: 51pt; height: 68pt; object-fit: cover; }
        .foto-kosong { width: 51pt; height: 68pt; text-align: center; padding-top: 24pt; border: .5pt solid #cbd5e1; }
        .nama-kader { font-size: 12pt; font-weight: bold; color: #0f2942; margin-bottom: 3pt; }
        .profil .qr { width: 75pt; text-align: center; font-size: 6.5pt; }
        .qr img { width: 48pt; height: 48pt; }
        .rincian { font-size: 8pt; margin-bottom: 5pt; }
        .rincian td, .rincian th { padding: 2pt 5pt; border-bottom: .5pt solid #e2e8f0; }
        .rincian th { text-align: left; color: #0f2942; }
        .rincian th[scope="row"] { width: 23%; font-weight: normal; color: #475569; }
        .rincian thead th { background: #eaf0f5; border-top: .6pt solid #cbd5e1; padding: 4pt 5pt; }
        .rincian td { overflow-wrap: break-word; }
        .pengesahan td { width: 50%; }
        .sign-space { height: 32pt; }
        .sign-name { font-weight: bold; text-decoration: underline; }
        .footer { color: #475569; border-top: .5pt solid #cbd5e1; margin-top: 7pt; padding-top: 3pt; font-size: 7pt; text-align: center; }
    </style>
</head>
<body>
@php
    $status = match ($anggota->user?->status) {
        'aktif' => 'Aktif',
        'nonaktif' => 'Nonaktif',
        default => 'Menunggu verifikasi',
    };
    $list = static function ($value, $fallback = '—') {
        if (is_array($value)) return implode(', ', array_filter($value)) ?: $fallback;
        return filled($value) ? $value : $fallback;
    };
    $education = $anggota->pendidikan_terakhir ?: '—';
    $educationDetail = $anggota->pendidikan_s1 ?: ($anggota->pendidikan_sma ?: ($anggota->pendidikan_smp ?: $anggota->pendidikan_sd));
    $history = $anggota->eventPeserta;
    $custom = is_array($anggota->custom_fields) ? $anggota->custom_fields : [];
    unset($custom['riwayat_ba']);
@endphp

@include('pdf.partials.kop')

<div class="judul-dokumen">
    <h1>Biodata Kader Muhammadiyah</h1>
    <p>REG. {{ str_pad($anggota->id, 5, '0', STR_PAD_LEFT) }}/MPKSDI-KRA/{{ now()->format('Y') }}</p>
</div>

<table class="profil">
    <tr>
        <td class="foto-kader">
            @if(!empty($fotoDataUri))
                <img src="{{ $fotoDataUri }}" alt="Foto kader">
            @else
                <div class="foto-kosong muted">Pasfoto<br>3 x 4</div>
            @endif
        </td>
        <td>
            <div class="nama-kader">{{ $anggota->nama_lengkap }}</div>
            <div>NIK {{ $anggota->nik ?: '-' }} &middot; NBM {{ $anggota->nbm ?: '-' }}</div>
            <div class="muted">Status keanggotaan: {{ $status }}</div>
        </td>
        <td class="qr">
            <img src="{{ $qrPng }}" alt="QR verifikasi"><br>Verifikasi biodata
        </td>
    </tr>
</table>

<table class="rincian">
    <thead><tr><th colspan="4">Identitas, Kontak, dan Pendidikan</th></tr></thead>
    <tbody>
        <tr>
            <th scope="row">Tempat / tanggal lahir</th>
            <td>{{ $anggota->tempat_lahir ?: '-' }}, {{ $anggota->tanggal_lahir?->translatedFormat('d M Y') ?: '-' }}@if($anggota->tanggal_lahir) ({{ $anggota->tanggal_lahir->age }} th)@endif</td>
            <th scope="row">Jenis kelamin / pernikahan</th>
            <td>{{ $anggota->jenis_kelamin ?: '-' }} / {{ $anggota->status_pernikahan ?: '-' }}</td>
        </tr>
        <tr>
            <th scope="row">Nama ayah</th><td>{{ $anggota->nama_ayah ?: '-' }}</td>
            <th scope="row">Nama ibu</th><td>{{ $anggota->nama_ibu ?: '-' }}</td>
        </tr>
        <tr>
            <th scope="row">WhatsApp</th><td>{{ $anggota->no_wa ?: '-' }}</td>
            <th scope="row">Email</th><td>{{ $anggota->email ?: '-' }}</td>
        </tr>
        <tr>
            <th scope="row">Alamat</th>
            <td colspan="3">{{ $anggota->alamat_rumah ?: '-' }}, {{ implode(', ', array_filter([$anggota->desa_kelurahan, $anggota->kecamatan, $anggota->kabupaten ?: 'Karanganyar'])) }}</td>
        </tr>
        <tr>
            <th scope="row">Pendidikan terakhir</th><td>{{ $education }}@if($educationDetail) - {{ $educationDetail }}@endif</td>
            <th scope="row">Bahasa</th><td>{{ $list($anggota->bahasa_dikuasai, 'Indonesia') }}</td>
        </tr>
    </tbody>
</table>

<table class="rincian">
    <thead><tr><th colspan="2">Amanah dan Profesi</th></tr></thead>
    <tbody>
        <tr><th scope="row">Profesi utama</th><td><b>{{ $anggota->pekerjaan ?: '—' }}</b></td></tr>
        <tr><th scope="row">Amanah AUM</th><td>@if($anggota->nama_aum)<b>{{ $anggota->nama_aum }}</b>@if($anggota->jabatan_aum) &mdash; {{ $anggota->jabatan_aum }}@endif @elseif($anggota->jabatan_aum){{ $anggota->jabatan_aum }}@else—@endif</td></tr>
        <tr><th scope="row">PCM · PRM</th><td><b>{{ $anggota->pcm ?: ($anggota->kecamatan ?: '—') }}</b> · {{ $anggota->prm ?: '—' }}</td></tr>
        <tr><th scope="row">Pimpinan Muhammadiyah</th><td>{{ $list($anggota->keaktifan_muhammadiyah) }}</td></tr>
        <tr><th scope="row">ORTOM & jabatan</th><td>@php
            $formattedOrtomList = [];
            if (!empty($anggota->keaktifan_ortom) && is_array($anggota->keaktifan_ortom)) {
                foreach ($anggota->keaktifan_ortom as $oItem) {
                    $j = $anggota->formatJabatanOrtom($oItem);
                    $formattedOrtomList[] = $j ? "{$oItem} ({$j})" : $oItem;
                }
            }
        @endphp {{ !empty($formattedOrtomList) ? implode(', ', $formattedOrtomList) : ($list($anggota->keaktifan_ortom) ?: '—') }}</td></tr>
        <tr><th scope="row">Organisasi lain</th><td>{{ $anggota->organisasi_lain ?: '—' }}</td></tr>
    </tbody>
</table>

<table class="rincian">
    <thead><tr><th colspan="4">Keagamaan dan Kemasyarakatan</th></tr></thead>
    <tbody>
        <tr>
            <th scope="row">Baca Al-Qur'an</th><td>{{ $anggota->kemampuan_baca_quran ?: '-' }}</td>
            <th scope="row">Salat di masjid</th><td>{{ $anggota->aktivitas_sholat_masjid ?: '-' }}</td>
        </tr>
        <tr>
            <th scope="row">Hafalan</th><td>{{ $anggota->hafalan_quran ?: '-' }}</td>
            <th scope="row">Takmir</th><td>{{ $anggota->keaktifan_takmir ?: 'Tidak' }}@if($anggota->jabatan_takmir) ({{ $anggota->jabatan_takmir }})@endif</td>
        </tr>
        <tr>
            <th scope="row">Kajian</th><td>{{ $anggota->aktivitas_kajian_agama ?: '-' }}</td>
            <th scope="row">Lembaga ZIS</th><td>{{ $list($anggota->lembaga_zis) }}</td>
        </tr>
        <tr><th scope="row">Aktivitas masjid</th><td colspan="3">{{ $anggota->aktifitas_jamaah_masjid ?: '-' }}</td></tr>
        <tr><th scope="row">Kemasyarakatan</th><td colspan="3">{{ $anggota->keaktifan_kemasyarakatan ?: '-' }}</td></tr>
    </tbody>
</table>

<table class="rincian">
    <thead><tr><th colspan="2">Riwayat Baitul Arqam dan Catatan</th></tr></thead>
    <tbody>
        @forelse($history as $item)
            <tr>
                <th scope="row">Riwayat Baitul Arqam</th>
                <td>{{ $item->event?->nama_event ?? '-' }}@if($item->status_kelulusan) ({{ $item->status_kelulusan }})@endif</td>
            </tr>
        @empty
            <tr><th scope="row">Riwayat Baitul Arqam</th><td>Belum tercatat</td></tr>
        @endforelse
        @foreach($custom as $key => $value)
            @php $text = is_array($value) ? implode(', ', array_filter($value)) : trim((string) $value); @endphp
            @if($text !== '')
                <tr><th scope="row">{{ ucwords(str_replace('_', ' ', $key)) }}</th><td>{{ $text }}</td></tr>
            @endif
        @endforeach
    </tbody>
</table>

<table class="pengesahan">
    <tr>
        <td>
            <b>Kader yang Bersangkutan</b>
            <div class="sign-space"></div>
            <div class="sign-name">{{ $anggota->nama_lengkap }}</div>
            <div class="muted">NBM {{ $anggota->nbm ?: '-' }}</div>
        </td>
        <td>
            <b>Ketua MPKSDI PDM Karanganyar</b>
            <div class="sign-space"></div>
            <div class="sign-name">H. Zainudin Ahpandi, S.E.</div>
        </td>
    </tr>
</table>

<div class="footer">Dicetak {{ now()->translatedFormat('d F Y, H:i') }} WIB</div>
</body>
</html>
