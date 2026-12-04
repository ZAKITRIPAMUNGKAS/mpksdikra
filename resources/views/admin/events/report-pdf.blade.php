<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Hasil Evaluasi Perkaderan — {{ $event->nama_event }}</title>
    @php
        $bobot = $event->getBobotKomposisi();
        $persen = fn ($v) => rtrim(rtrim(number_format($v * 100, 1, ',', ''), '0'), ',');
        $totalBelum = $totalPeserta - $totalLulus - $totalBersyarat - $totalTidakLulus;

        // Penandatangan & TTD mengikuti pengaturan sertifikat kegiatan.
        $ttd = function (?string $path) {
            if ($path && \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                return 'data:image/png;base64,'.base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($path));
            }

            return '';
        };
        $ttdKiri = $ttd($event->ttd_kiri_path);
        $ttdKanan = $ttd($event->ttd_kanan_path);
        $jabatanKiri = $event->jabatan_penandatangan_kiri ?: 'Master of Training (MoT)';
        $namaKiri = $event->nama_penandatangan_kiri ?: ($event->fasilitator->first()?->name ?? '..............................');
        $ketKiri = $event->keterangan_penandatangan_kiri ?: 'Instruktur Perkaderan';
        $jabatanKanan = $event->jabatan_penandatangan_sertifikat ?: 'Ketua MPKSDI PDM Karanganyar';
        $namaKanan = $event->nama_penandatangan_sertifikat ?: '..............................';
        $ketKanan = $event->nbm_penandatangan_sertifikat ? 'NBM. '.$event->nbm_penandatangan_sertifikat : 'Pimpinan Daerah Muhammadiyah';
    @endphp
    <style>
        @include('pdf.partials.administrasi-style')
        @page { size: A4 landscape; margin: 11mm 12mm 15mm; }
        body { font-size: 8pt; }
        .page-footer {
            position: fixed; left: 0; right: 0; bottom: -8mm;
            font-size: 7pt; color: #475569; border-top: .5pt solid #cbd5e1; padding-top: 2pt;
        }
        .ringkasan { page-break-inside: avoid; }
        .ringkasan > tbody > tr > td { width: 50%; padding-right: 6pt; }
        .ringkasan > tbody > tr > td + td { padding-right: 0; padding-left: 6pt; }
        .ringkasan .metadata { font-size: 7.5pt; }
        .ringkasan th, .ringkasan td { padding: 3pt 5pt; }
        .ringkasan th[scope="row"] { width: 23%; }
        .data-table { font-size: 7.5pt; }
        .data-table th, .data-table td { padding: 4pt 3pt; vertical-align: middle; text-align: center; }
        .data-table th.kiri, .data-table td.kiri { text-align: left; padding-left: 5pt; }
        .data-table .grup th { background: #0f2942; color: #fff; }
        .data-table td.na { font-weight: bold; color: #005c8a; }
        .nama { font-weight: bold; }
        .nbm, .redup { font-size: 7pt; color: #475569; }
        .pedoman { margin: 8pt 0; border-left: 1.5pt solid #b48327; padding: 3pt 7pt; color: #475569; page-break-inside: avoid; }
        .pedoman .j { color: #0f2942; }
        .pengesahan td { width: 50%; }
        .ttd-ruang { height: 15mm; }
        .ttd-ruang img { height: 14mm; max-width: 50mm; }
        .ttd-nama { font-weight: bold; text-decoration: underline; }
        .ttd-ket { color: #475569; font-size: 7pt; }
    </style>
</head>
<body>

    <div class="page-footer">
        MPKSDI PDM Karanganyar &middot; Dicetak {{ now()->translatedFormat('d F Y, H:i') }} WIB
    </div>

    @include('pdf.partials.kop')

    <div class="judul-dokumen">
        <h1>Laporan Evaluasi dan Kelulusan</h1>
        <p>{{ $event->nama_event }}</p>
    </div>

    <table class="ringkasan">
        <tr>
            <td>
                <table class="metadata">
                    <tr>
                        <th scope="row">Sasaran</th>
                        <td>{{ $event->sasaran ?? 'Pimpinan dan Kader Persyarikatan' }}</td>
                    </tr>
                    <tr>
                        <th scope="row">Tanggal</th>
                        <td>{{ $event->tanggal_mulai?->translatedFormat('d F Y') ?? '-' }}@if($event->tanggal_selesai && (!$event->tanggal_mulai || !$event->tanggal_selesai->isSameDay($event->tanggal_mulai))) s.d. {{ $event->tanggal_selesai->translatedFormat('d F Y') }}@endif</td>
                    </tr>
                    <tr>
                        <th scope="row">Lokasi</th>
                        <td>{{ $event->lokasi ?? 'Gedung Dakwah PDM Karanganyar' }}</td>
                    </tr>
                    <tr>
                        <th scope="row">Status</th><td>{{ ucfirst($event->status) }}</td>
                    </tr>
                </table>
            </td>
            <td>
                <table class="metadata tengah">
                    <tr>
                        <th>Peserta</th><th>Lulus</th><th>Lulus Bersyarat</th><th>Tidak Lulus</th><th>Belum Ditetapkan</th>
                    </tr>
                    <tr>
                        <td>{{ $totalPeserta }}</td><td>{{ $totalLulus }}</td><td>{{ $totalBersyarat }}</td><td>{{ $totalTidakLulus }}</td><td>{{ $totalBelum }}</td>
                    </tr>
                    <tr>
                        <th colspan="2" scope="row">Nilai akhir</th>
                        <td colspan="3" style="text-align: left;">Rerata {{ number_format($rerataNA, 1) }} &middot; Min. {{ number_format($terendahNA, 1) }} &middot; Maks. {{ number_format($tertinggiNA, 1) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- 4. Tabel rekap & peringkat --}}
    <table class="data-table tabel-data">
        <thead>
            <tr class="grup">
                <th colspan="3" style="text-align: left; padding-left: 6px;">Peserta</th>
                <th colspan="3">Kognitif</th>
                <th colspan="3">Afektif, Psikomotor &amp; Keaktifan</th>
                <th>Kehadiran</th>
                <th colspan="2">Hasil Akhir</th>
            </tr>
            <tr>
                <th style="width: 5%;">Peringkat</th>
                <th style="width: 23%;" class="kiri">Nama Lengkap Kader</th>
                <th style="width: 14%;" class="kiri">Utusan / Cabang</th>
                <th style="width: 5%;">Pretest</th>
                <th style="width: 5%;">Posttest</th>
                <th style="width: 5%;">N-Gain</th>
                <th style="width: 6%;">Afektif</th>
                <th style="width: 7%;">Psikomotor</th>
                <th style="width: 6%;">Keaktifan</th>
                <th style="width: 6%;">Presensi</th>
                <th style="width: 7%;">Nilai Akhir</th>
                <th style="width: 11%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ranking as $p)
                @php
                    $status = $p->status_kelulusan ?? '-';
                    $kertas = $tesKertas[$p->anggota_id] ?? [];
                    $a = $p->anggota;
                    $utusan = $a->pcm ? 'PCM '.$a->pcm : ($a->kecamatan ? 'PCM '.$a->kecamatan : ($a->aum_tempat_tugas ?: 'Karanganyar'));
                @endphp
                <tr>
                    <td><b>{{ $p->ranking ?? '-' }}</b></td>
                    <td class="kiri">
                        <span class="nama">{{ $a->nama_lengkap }}</span>
                        @if($a->nbm)<br><span class="nbm">NBM {{ $a->nbm }}</span>@endif
                    </td>
                    <td class="kiri" style="color: #334155;">{{ $utusan }}</td>
                    <td>{{ number_format($p->nilai_pretest, 1) }}@if(in_array('pretest', $kertas, true))<sup style="color:#b45309;font-weight:bold;">K</sup>@endif</td>
                    <td>{{ number_format($p->nilai_posttest, 1) }}@if(in_array('posttest', $kertas, true))<sup style="color:#b45309;font-weight:bold;">K</sup>@endif</td>
                    <td class="{{ (float) $p->n_gain == 0.0 ? 'redup' : '' }}">{{ number_format($p->n_gain, 2) }}</td>
                    <td>{{ number_format($p->nilai_afektif, 1) }}</td>
                    <td class="{{ (float) $p->nilai_psikomotor == 0.0 ? 'redup' : '' }}">{{ number_format($p->nilai_psikomotor, 1) }}</td>
                    <td class="{{ (float) ($p->nilai_keaktifan ?? 0) == 0.0 ? 'redup' : '' }}">{{ number_format($p->nilai_keaktifan ?? 0, 1) }}</td>
                    <td>{{ number_format($p->nilai_kehadiran, 1) }}%</td>
                    <td class="na">{{ number_format($p->nilai_akhir, 2) }}</td>
                    <td>{{ $status }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" style="padding: 16px; color: #94a3b8; font-style: italic;">
                        Belum ada data nilai atau peserta terdaftar pada event ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- 5. Pedoman nilai --}}
    <div class="pedoman">
        <b class="j">Pedoman Nilai &amp; Kelulusan</b><br>
        1. <b>Nilai Akhir (NA)</b> = {{ $persen($bobot['kognitif']) }}% Kognitif ({{ $persen($bobot['posttest_dalam_kognitif']) }}% Posttest + {{ $persen($bobot['ngain_dalam_kognitif']) }}% N-Gain)
        + {{ $persen($bobot['psikomotor']) }}% Psikomotor + {{ $persen($bobot['afektif']) }}% Afektif{{ $bobot['keaktifan'] > 0 ? ' + '.$persen($bobot['keaktifan']).'% Keaktifan' : '' }}.<br>
        @if($event->rtlSyaratKelulusan())
        2. <b>Lulus</b>: presensi 100%, menyelesaikan Posttest, dan menyerahkan RTL. <b>Lulus Bersyarat</b>: presensi 75&ndash;99% atau RTL/Posttest masih dalam proses. <b>Tidak Lulus</b>: presensi &lt; 75%.
        @else
        2. <b>Lulus</b>: presensi 100% dan menyelesaikan Posttest. <b>Lulus Bersyarat</b>: presensi 75&ndash;99% atau Posttest masih dalam proses. <b>Tidak Lulus</b>: presensi &lt; 75%. RTL bersifat opsional pada kegiatan ini.
        @endif
        @if($tesKertas->isNotEmpty())<br><sup style="color:#b45309;font-weight:bold;">K</sup> = nilai pretest/posttest diinput admin dari lembar jawaban kertas, dinilai dengan kunci jawaban yang sama.@endif
    </div>

    {{-- 6. Pengesahan --}}
    <table class="pengesahan">
        <tr>
            <td>
                Mengetahui,<br>
                <b>{{ $jabatanKiri }}</b>
                <div class="ttd-ruang">@if($ttdKiri)<img src="{{ $ttdKiri }}" alt="TTD">@endif</div>
                <div class="ttd-nama">{{ $namaKiri }}</div>
                <div class="ttd-ket">{{ $ketKiri }}</div>
            </td>
            <td>
                Karanganyar, {{ now()->translatedFormat('d F Y') }}<br>
                <b>{{ $jabatanKanan }}</b>
                <div class="ttd-ruang">@if($ttdKanan)<img src="{{ $ttdKanan }}" alt="TTD">@endif</div>
                <div class="ttd-nama">{{ $namaKanan }}</div>
                <div class="ttd-ket">{{ $ketKanan }}</div>
            </td>
        </tr>
    </table>

</body>
</html>
