<table>
    <thead>
        <tr>
            <th colspan="15" style="font-size: 14pt; font-weight: bold; text-align: center; color: #002b40;">
                PIMPINAN DAERAH MUHAMMADIYAH KABUPATEN KARANGANYAR
            </th>
        </tr>
        <tr>
            <th colspan="15" style="font-size: 12pt; font-weight: bold; text-align: center; color: #005c8a;">
                MAJELIS PEMBINAAN KADER DAN SUMBER DAYA INSANI (MPKSDI)
            </th>
        </tr>
        <tr>
            <th colspan="15" style="font-size: 11pt; font-weight: bold; text-align: center;">
                REKAPITULASI HASIL KELULUSAN &amp; EVALUASI PERKADERAN BAITUL ARQAM
            </th>
        </tr>
        <tr>
            <th colspan="15" data-type="s" style="font-size: 10pt; text-align: center; font-style: italic; color: #475569;">
                {{ mb_strtoupper($event->nama_event) }}
            </th>
        </tr>
        <tr>
            <th colspan="15"></th>
        </tr>
        <tr>
            <th style="font-weight: bold; text-align: left;">Waktu Pelaksanaan</th>
            <th colspan="4" style="text-align: left;">: {{ $event->tanggal_mulai->format('d/m/Y') }} s.d. {{ $event->tanggal_selesai->format('d/m/Y') }}</th>
            <th style="font-weight: bold; text-align: left;">Total Peserta</th>
            <th colspan="2" style="text-align: left;">: {{ $totalPeserta ?? $ranking->count() }} Orang</th>
            <th style="font-weight: bold; text-align: left;">Lulus Bersyarat</th>
            <th colspan="6" style="text-align: left;">: {{ $totalBersyarat ?? 0 }} Orang</th>
        </tr>
        <tr>
            <th style="font-weight: bold; text-align: left;">Lokasi / Tempat</th>
            <th colspan="4" style="text-align: left;">: {{ $event->lokasi ?: '—' }}</th>
            <th style="font-weight: bold; text-align: left;">Lulus Murni</th>
            <th colspan="2" style="text-align: left;">: {{ $totalLulus ?? 0 }} Orang</th>
            <th style="font-weight: bold; text-align: left;">Tidak Lulus</th>
            <th colspan="6" style="text-align: left;">: {{ $totalTidakLulus ?? 0 }} Orang</th>
        </tr>
        <tr>
            <th style="font-weight: bold; text-align: left;">Sasaran Jenjang</th>
            <th colspan="4" style="text-align: left;">: {{ $event->sasaran ?: '—' }}</th>
            <th style="font-weight: bold; text-align: left;">Rata-rata Nilai</th>
            <th colspan="2" style="text-align: left;">: {{ number_format($rerataNA ?? 0, 2) }}</th>
            <th style="font-weight: bold; text-align: left;">Dicetak Pada</th>
            <th colspan="6" style="text-align: left;">: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</th>
        </tr>
        <tr>
            <th colspan="15"></th>
        </tr>
        <tr style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: center;">
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: center;">Ranking</th>
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: center;">NBM</th>
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: left;">Nama Lengkap Kader</th>
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: center;">L/P</th>
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: left;">Cabang (Kecamatan)</th>
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: left;">Ranting / AUM</th>
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: center;">Pretest</th>
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: center;">Posttest</th>
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: center;">N-Gain</th>
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: center;">Afektif</th>
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: center;">{{ $event->penilaian_tanpa_praktik ? 'Psikomotor' : 'Praktik' }}</th>
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: center;">Keaktifan</th>
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: center;">Kehadiran (%)</th>
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: center;">Nilai Akhir (NA)</th>
            <th style="background-color: #002b40; color: #ffffff; font-weight: bold; text-align: center;">Status Kelulusan</th>
        </tr>
    </thead>
    <tbody>
        @forelse($ranking as $p)
        @php
            $kertas = $tesKertas[$p->anggota_id] ?? [];
        @endphp
        <tr>
            <td style="text-align: center; font-weight: bold;">{{ $p->ranking ?? '-' }}</td>
            <td data-type="s" data-format="@" style="text-align: center;">{{ $p->anggota->nbm ?? '-' }}</td>
            <td data-type="s">{{ $p->anggota->nama_lengkap }}</td>
            <td data-type="s" style="text-align: center;">{{ $p->anggota->jenis_kelamin ?? '-' }}</td>
            <td data-type="s">{{ $p->anggota->pcm ? 'PCM ' . $p->anggota->pcm : ($p->anggota->kecamatan ? 'PCM ' . $p->anggota->kecamatan : '-') }}</td>
            <td data-type="s">{{ $p->anggota->prm ?: ($p->anggota->desa_kelurahan ?? ($p->anggota->aum_tempat_tugas ?? '-')) }}</td>
            <td data-type="n" data-format="0.00" style="text-align: center;{{ in_array('pretest', $kertas, true) ? ' background-color: #fef3c7;' : '' }}">{{ $p->nilai_pretest }}</td>
            <td data-type="n" data-format="0.00" style="text-align: center;{{ in_array('posttest', $kertas, true) ? ' background-color: #fef3c7;' : '' }}">{{ $p->nilai_posttest }}</td>
            <td data-type="n" data-format="0.000" style="text-align: center;">{{ $p->n_gain }}</td>
            <td data-type="n" data-format="0.00" style="text-align: center;">{{ $p->nilai_afektif }}</td>
            <td data-type="n" data-format="0.00" style="text-align: center;">{{ $p->nilai_psikomotor }}</td>
            <td data-type="n" data-format="0.00" style="text-align: center;">{{ $p->nilai_keaktifan }}</td>
            <td data-type="n" data-format="0.00%" style="text-align: center;">{{ round($p->nilai_kehadiran / 100, 4) }}</td>
            <td data-type="n" data-format="0.00" style="text-align: center; font-weight: bold; color: #005c8a;">{{ $p->nilai_akhir }}</td>
            <td style="text-align: center; font-weight: bold;">{{ $p->status_kelulusan ?? '-' }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="15" style="text-align: center; font-style: italic;">Belum ada data peserta terdaftar.</td>
        </tr>
        @endforelse
        <tr>
            <td colspan="15"></td>
        </tr>
        <tr>
            <td colspan="15" style="font-size: 8pt; font-style: italic; color: #64748b;">
                * @include('admin.events.partials.rumus-nilai-akhir') Kolom N-Gain menampilkan indeks asli. Kehadiran minimal 75% untuk Lulus Bersyarat.
            </td>
        </tr>
        @if($tesKertas->isNotEmpty())
        <tr>
            <td colspan="15" style="font-size: 8pt; font-style: italic; color: #92400e;">
                * Sel Pretest/Posttest berlatar kuning = nilai diinput admin dari lembar jawaban kertas (dinilai dengan kunci jawaban yang sama).
            </td>
        </tr>
        @endif
    </tbody>
</table>
