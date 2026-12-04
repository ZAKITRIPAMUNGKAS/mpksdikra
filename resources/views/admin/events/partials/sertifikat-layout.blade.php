<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judulSertifikat }}</title>
    <style>
        @include('admin.events.partials.sertifikat-style')
    </style>
</head>
<body>
    <div class="bingkai-sertifikat"></div>
    <div class="bingkai-dalam"></div>

    @php
        $logoMuhammadiyah = file_exists(public_path('aset/logo-muhammadiyah.png'))
            ? 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('aset/logo-muhammadiyah.png')))
            : '';
        $logoMpksdi = file_exists(public_path('aset/logo-mpksdi.png'))
            ? 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('aset/logo-mpksdi.png')))
            : '';

        // Resolve Signature MoT (Left Signatory)
        $signatureMot = '';
        if (!empty($event->ttd_kiri_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($event->ttd_kiri_path)) {
            $signatureMot = 'data:image/png;base64,' . base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($event->ttd_kiri_path));
        } elseif (empty($event->nama_penandatangan_kiri) || str_contains(strtolower($event->nama_penandatangan_kiri), 'sriyanto')) {
            if (file_exists(public_path('aset/signature-mot.png'))) {
                $signatureMot = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('aset/signature-mot.png')));
            }
        }

        // Resolve Signature Ketua (Right Signatory)
        $signatureKetua = '';
        if (!empty($event->ttd_kanan_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($event->ttd_kanan_path)) {
            $signatureKetua = 'data:image/png;base64,' . base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($event->ttd_kanan_path));
        } elseif (empty($event->nama_penandatangan_sertifikat) || str_contains(strtolower($event->nama_penandatangan_sertifikat), 'zainudin')) {
            if (file_exists(public_path('aset/signature-ketua.png'))) {
                $signatureKetua = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('aset/signature-ketua.png')));
            }
        }

        $jabatanKiri = $event->jabatan_penandatangan_kiri ?: 'Master of Training (MoT)';
        $namaKiri = $event->nama_penandatangan_kiri ?: ($event->fasilitator->first()?->name ?? 'Drs. H. Sriyanto, M.Pd.');
        $keteranganKiri = $event->keterangan_penandatangan_kiri ?: 'Instruktur Utama Perkaderan';

        $jabatanKanan = $event->jabatan_penandatangan_sertifikat ?: 'Ketua MPKSDI PDM Karanganyar';
        $namaKanan = $event->nama_penandatangan_sertifikat ?: '-';
        $nbmKanan = $event->nbm_penandatangan_sertifikat ? ('NBM. ' . $event->nbm_penandatangan_sertifikat) : '-';

        $tanggalMulai = $event->tanggal_mulai ? $event->tanggal_mulai->translatedFormat('d F Y') : '-';
        $tanggalSelesai = $event->tanggal_selesai ? $event->tanggal_selesai->translatedFormat('d F Y') : '-';
        $tanggalEventFormatted = ($tanggalMulai === $tanggalSelesai) ? $tanggalMulai : ($tanggalMulai . ' s.d. ' . $tanggalSelesai);
        $tanggalTerbit = $event->tanggal_terbit_sertifikat?->translatedFormat('d F Y') ?? ($event->tanggal_selesai?->translatedFormat('d F Y') ?? date('d F Y'));

        $sesiList = $event->sesi->filter(fn($s) => $s->jenis === 'materi' || !empty($s->judul_materi) || !empty($s->nama_sesi))->values();
        $totalMenit = 0;
        foreach ($sesiList as $s) {
            $menit = ($s->jam_mulai && $s->jam_selesai)
                ? max(0, (strtotime($s->jam_selesai) - strtotime($s->jam_mulai)) / 60)
                : (($s->waktu_mulai && $s->waktu_selesai) ? max(0, $s->waktu_mulai->diffInMinutes($s->waktu_selesai)) : null);
            if ($menit !== null) {
                $totalMenit += $menit;
            }
        }
        if ($totalMenit === 0 && count($sesiList) === 0) {
            $totalMenit = 525;
        }
    @endphp

    @foreach($items as $item)
        @if(!$loop->first)
            <div class="page-break"></div>
        @endif

        @include('admin.events.partials.sertifikat-halaman', $item)
    @endforeach
</body>
</html>
