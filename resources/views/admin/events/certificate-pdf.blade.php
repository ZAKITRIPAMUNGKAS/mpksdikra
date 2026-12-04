@include('admin.events.partials.sertifikat-layout', [
    'judulSertifikat' => 'Sertifikat Baitul Arqam - '.$peserta->anggota->nama_lengkap,
    'items' => [compact('peserta', 'nilai') + ['qrPng' => $qrPng ?? null]],
])
