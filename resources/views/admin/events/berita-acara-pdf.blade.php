<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Berita Acara Yudisium — {{ $event->nama_event }}</title>
    <style>
        @include("pdf.partials.administrasi-style")
        body { font-size: 8.5pt; }
        .narasi { margin: 0 0 7pt; line-height: 1.4; }
        .bagian { margin: 8pt 0 4pt; color: #0f2942; font-size: 9pt; page-break-after: avoid; }
        .total-row { font-weight: bold; }
        .tabel-data th, .tabel-data td { padding-top: 2.5pt; padding-bottom: 2.5pt; }
        .pengesahan td { padding: 0 3pt; }
        .sign-title { font-weight: bold; min-height: 23pt; margin-bottom: 24pt; }
        .sign-name { margin: 0; font-weight: bold; }
        .sign-sub { margin: 2pt 0 0; font-size: 7pt; color: #475569; }
    </style>
</head>
<body>

    @include('pdf.partials.kop')

    <div class="judul-dokumen">
        <h1>Berita Acara Sidang Pleno Yudisium Kelulusan</h1>
        <p>Nomor: {{ $event->id }}/BA.YUD/MPKSDI-KRA/{{ $event->tanggal_selesai?->format('m/Y') ?? '-' }}</p>
    </div>

    <table class="metadata">
        <tr><th scope="row" style="width: 20%;">Kegiatan</th><td colspan="3">{{ $event->nama_event }}</td></tr>
        <tr>
            <th scope="row">Tanggal Sidang</th><td>{{ $event->tanggal_selesai?->translatedFormat('d F Y') ?? '-' }}</td>
            <th scope="row">Tempat</th><td>{{ $event->lokasi ?: 'Kabupaten Karanganyar' }}</td>
        </tr>
    </table>

    <p class="narasi">
        Dewan Instruktur dan Pimpinan MPKSDI PDM Karanganyar menetapkan hasil yudisium berdasarkan
        presensi, evaluasi kognitif, penilaian psikomotor, dan keaktifan peserta
        @if($event->isianDiadakan('afektif'))
            serta penilaian afektif
        @endif
        @if($event->rtlSyaratKelulusan())
            dan tugas Rencana Tindak Lanjut (RTL)
        @endif.
    </p>

    {{-- 4. Rekapitulasi Statistik Kelulusan --}}
    <h2 class="bagian">I. Rekapitulasi Keputusan Kelulusan</h2>
    <table class="tabel-data">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 45%;">Kategori Hasil Yudisium</th>
                <th style="width: 25%;">Jumlah Kader</th>
                <th style="width: 25%;">Persentase (%)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="tengah">1</td>
                <td><strong>LULUS MURNI</strong> (Memenuhi seluruh syarat kehadiran &amp; tugas)</td>
                <td class="tengah">{{ $totalLulus }} Orang</td>
                <td class="tengah">{{ $totalPeserta > 0 ? round(($totalLulus / $totalPeserta) * 100, 1) : 0 }}%</td>
            </tr>
            <tr>
                <td class="tengah">2</td>
                <td><strong>LULUS BERSYARAT</strong> (Menyelesaikan perbaikan tugas/presensi)</td>
                <td class="tengah">{{ $totalBersyarat }} Orang</td>
                <td class="tengah">{{ $totalPeserta > 0 ? round(($totalBersyarat / $totalPeserta) * 100, 1) : 0 }}%</td>
            </tr>
            <tr>
                <td class="tengah">3</td>
                <td><strong>TIDAK LULUS</strong> (Kehadiran &lt; 75% / Tidak memenuhi syarat)</td>
                <td class="tengah">{{ $totalTidakLulus }} Orang</td>
                <td class="tengah">{{ $totalPeserta > 0 ? round(($totalTidakLulus / $totalPeserta) * 100, 1) : 0 }}%</td>
            </tr>
            @if($totalPeserta > $totalLulus + $totalBersyarat + $totalTidakLulus)
                @php $totalBelum = $totalPeserta - $totalLulus - $totalBersyarat - $totalTidakLulus; @endphp
                <tr>
                    <td class="tengah">4</td>
                    <td><strong>Belum ditetapkan</strong></td>
                    <td class="tengah">{{ $totalBelum }} Orang</td>
                    <td class="tengah">{{ round($totalBelum / $totalPeserta * 100, 1) }}%</td>
                </tr>
            @endif
            <tr class="total-row">
                <td colspan="2" style="text-align: right;"><strong>TOTAL PESERTA TERDAFTAR</strong></td>
                <td class="tengah"><strong>{{ $totalPeserta }} Orang</strong></td>
                <td class="tengah"><strong>{{ $totalPeserta > 0 ? '100%' : '0%' }}</strong></td>
            </tr>
        </tbody>
    </table>

    {{-- Indikator Metrik Nilai --}}
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 7.5pt;">
        <tr>
            <td style="padding: 4pt 6pt; background: #f8fafc; border: .5pt solid #cbd5e1;">
                Rerata Nilai Akhir: <strong>{{ number_format($rerataNA, 2) }}</strong> &bull; 
                Nilai Tertinggi: <strong>{{ number_format($tertinggiNA, 2) }}</strong> &bull; 
                Nilai Terendah: <strong>{{ number_format($terendahNA, 2) }}</strong>
            </td>
        </tr>
    </table>

    {{-- 5. Anugerah 5 Kader Teladan / Terbaik --}}
    <h2 class="bagian">II. Lima Peringkat Teratas</h2>
    <table class="tabel-data">
        <thead>
            <tr>
                <th style="width: 7%;">Peringkat</th>
                <th style="width: 38%;">Nama Lengkap Kader</th>
                <th style="width: 25%;">Asal Utusan / Cabang</th>
                <th style="width: 15%;">Nilai Akhir</th>
                <th style="width: 15%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($top5 as $idx => $t)
            <tr>
                <td style="text-align: center; font-weight: bold;">{{ $idx + 1 }}</td>
                <td><strong>{{ $t->anggota->nama_lengkap ?? '-' }}</strong></td>
                <td>{{ $t->anggota->pcm ?: ($t->anggota->kecamatan ?: '-') }}</td>
                <td style="text-align: center; font-weight: bold; color: #005c8a;">{{ number_format($t->nilai_akhir, 2) }}</td>
                <td style="text-align: center;">{{ $t->status_kelulusan }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="text-align: center; color: #64748b;">Belum ada data nilai peserta.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <p class="narasi">
        Berita acara ini digunakan sebagai dasar penerbitan sertifikat sesuai hasil yudisium.
    </p>

    {{-- 7. Lembar Tanda Tangan 3 Pihak --}}
    <table class="pengesahan">
        <tr>
            <td style="width: 33%;">
                <div class="sign-title">
                    Master of Training (MoT),<br>
                    <span style="font-weight: normal; font-size: 7.5pt;">Ketua Tim Instruktur</span>
                </div>
                <div class="sign-name">( ........................................ )</div>
                <div class="sign-sub">NBM. ............................</div>
            </td>
            <td style="width: 34%;">
                <div class="sign-title">
                    Imam Training,<br>
                    <span style="font-weight: normal; font-size: 7.5pt;">Pembina Ibadah &amp; Spiritual</span>
                </div>
                <div class="sign-name">( ........................................ )</div>
                <div class="sign-sub">NBM. ............................</div>
            </td>
            <td style="width: 33%;">
                <div class="sign-title">
                    Ketua MPKSDI PDM Karanganyar,<br>
                    <span style="font-weight: normal; font-size: 7.5pt;">Penanggung Jawab Perkaderan</span>
                </div>
                <div class="sign-name">H. Zainudin Ahpandi, S.E.</div>
                <div class="sign-sub">NBM. 883.693</div>
            </td>
        </tr>
    </table>



</body>
</html>
