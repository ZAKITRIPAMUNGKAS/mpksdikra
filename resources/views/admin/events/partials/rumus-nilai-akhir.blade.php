@php
    $bobot = $event->getBobotEfektifPenilaian();
    $persen = fn ($bobot) => rtrim(rtrim(number_format($bobot * 100, 2, ',', ''), '0'), ',');
    $afektif = $event->isianDiadakan('afektif') ? ' + '.$persen($bobot['afektif']).'% Afektif' : '';
    $dasarKognitif = $event->penilaian_tanpa_praktik ? 'rata-rata Pretest dan Posttest' : 'Posttest';
    $bobotDasarKognitif = $bobot['pretest_dalam_kognitif'] + $bobot['posttest_dalam_kognitif'];
    $dasarPsikomotor = $event->penilaian_tanpa_praktik ? $persen($bobot['presensi_dalam_psikomotor']).'% Presensi' : $persen($bobot['praktik_dalam_psikomotor']).'% Praktik';
@endphp
NA = {{ $persen($bobot['kognitif']) }}% Kognitif ({{ $persen($bobotDasarKognitif) }}% {{ $dasarKognitif }} + {{ $persen($bobot['ngain_dalam_kognitif']) }}% N-Gain × 100)
+ {{ $persen($bobot['psikomotor']) }}% Psikomotor ({{ $dasarPsikomotor }} + {{ $persen($bobot['keaktifan_dalam_psikomotor']) }}% Keaktifan){{ $afektif }}.
Bobot efektif N-Gain {{ $persen($bobot['kognitif'] * $bobot['ngain_dalam_kognitif']) }}% dari NA. Untuk menghitung NA, N-Gain dibatasi antara −1 dan +1.
