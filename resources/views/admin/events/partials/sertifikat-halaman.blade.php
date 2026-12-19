@php
    // $sisi: 'duplex' (depan + belakang), 'depan' (sertifikat saja), 'belakang' (transkrip saja)
    $sisi = $sisi ?? 'duplex';
    $statusLulus = in_array($nilai->status_kelulusan ?? null, ['Lulus', 'Lulus Bersyarat'], true);
    $tampilkanKelulusan = $statusLulus && $sisi !== 'depan';
    $statusTeks = $tampilkanKelulusan ? $nilai->status_kelulusan : 'Peserta';
@endphp
@if($sisi !== 'belakang')
    {{-- ==================== HALAMAN 1: SERTIFIKAT UTAMA (F4 landscape, mengisi lembar) ==================== --}}
    @php
        $namaPenerima = mb_strtoupper($peserta->anggota->nama_lengkap);
        $ukuranNama = mb_strlen($namaPenerima) > 60 ? 20 : (mb_strlen($namaPenerima) > 40 ? 24 : 30);
        $ukuranKegiatan = mb_strlen($event->nama_event) > 70 ? 11 : (mb_strlen($event->nama_event) > 45 ? 12.5 : 14);
    @endphp
    <div class="page-content" style="text-align: center; padding-top: 2mm;">

        {{-- Kop: logo & lembaga --}}
        <table style="margin: 0 auto; border-collapse: collapse;">
            <tr>
                <td style="vertical-align: middle; padding-right: 5mm;">
                    @if($logoMuhammadiyah)
                        <img src="{{ $logoMuhammadiyah }}" style="height: 12mm; width: auto;" alt="Logo Muhammadiyah">
                    @endif
                </td>
                <td style="vertical-align: middle; padding-right: 5mm; color: #b48327; font-size: 18pt; line-height: 1;">|</td>
                <td style="vertical-align: middle;">
                    @if($logoMpksdi)
                        <img src="{{ $logoMpksdi }}" style="height: 12mm; width: auto;" alt="Logo MPKSDI">
                    @endif
                </td>
            </tr>
        </table>
        <div style="font-size: 13pt; font-weight: bold; color: #0f2942; letter-spacing: 1px; margin-top: 1.8mm;">
            PIMPINAN DAERAH MUHAMMADIYAH KABUPATEN KARANGANYAR
        </div>
        <div style="font-size: 10pt; font-weight: bold; color: #005c8a; letter-spacing: 0.6px; margin-top: 0.8mm;">
            MAJELIS PEMBINAAN KADER DAN SUMBER DAYA INSANI (MPKSDI)
        </div>

        {{-- Judul & Nomor --}}
        <div class="serif" style="font-size: 34pt; font-weight: bold; color: #0f2942; letter-spacing: 4pt; line-height: 1; margin-top: 1.4mm;">
            SERTIFIKAT
        </div>
        <div class="aksen"></div>
        <div style="font-size: 10pt; font-weight: bold; color: #1e293b; letter-spacing: 0.4px;">
            Nomor: {{ $event->generateNomorSertifikat($peserta->id) }}
        </div>

        {{-- Penerima --}}
        <div style="font-size: 12pt; font-style: italic; color: #475569; margin-top: 1.4mm;">
            Diberikan kepada:
        </div>
        <div class="serif" style="font-size: {{ $ukuranNama }}pt; font-weight: bold; color: #0f2942; line-height: 1.15; margin-top: 1mm;">
            {{ $namaPenerima }}
        </div>
        <div style="width: 150mm; margin: 1.5mm auto 0; border-top: 1.2px solid #b48327; height: 1px;"></div>
        <div style="font-size: 11pt; font-weight: bold; color: #334155; margin-top: 1.4mm;">
            @if($peserta->anggota->nbm)
                NBM: {{ $peserta->anggota->nbm }} &nbsp;&middot;&nbsp;
            @endif
            Utusan: PCM {{ $peserta->anggota->pcm ?: ($peserta->anggota->kecamatan ?: 'Karanganyar') }}
        </div>

        {{-- Pernyataan & kegiatan --}}
        <div style="font-size: 11pt; color: #334155; margin-top: 1.4mm;">
            {{ ! $tampilkanKelulusan ? 'Telah mengikuti' : ($nilai->status_kelulusan === 'Lulus Bersyarat' ? 'Telah memenuhi persyaratan kelulusan bersyarat' : 'Telah memenuhi persyaratan kelulusan') }} pada kegiatan:
        </div>
        <div style="margin: 2mm auto 0;">
            <div style="display: inline-block; padding: 1mm 3mm; color: #0f2942; font-weight: bold; font-size: {{ $ukuranKegiatan }}pt; letter-spacing: 0.8px; text-transform: uppercase; max-width: 250mm;">
                {{ $event->nama_event }}
            </div>
        </div>
        <div style="font-size: 10pt; color: #334155; line-height: 1.4; margin: 1.4mm auto 0;">
            yang diselenggarakan pada tanggal <b>{{ $tanggalEventFormatted }}</b>
            @if($event->lokasi)bertempat di <b>{{ $event->lokasi }}</b>@endif,
            {{ $tampilkanKelulusan ? 'dan berdasarkan evaluasi dinyatakan:' : 'sebagai:' }}
        </div>

        {{-- Status --}}
        <table style="margin: 2mm auto 0; border-collapse: collapse;">
            <tr>
                <td style="width: 45mm; vertical-align: middle; padding-right: 5mm;">
                    <div style="border-top: 1.2px solid #b48327; height: 1px;"></div>
                </td>
                <td style="vertical-align: middle; text-align: center; white-space: nowrap;">
                    <span class="serif" style="font-size: 21pt; font-weight: bold; color: #0f2942; letter-spacing: 7px;">
                        {{ strtoupper($statusTeks) }}
                    </span>
                    @if($tampilkanKelulusan && $nilai->grade)
                        <span style="font-size: 11pt; font-weight: bold; color: #334155; letter-spacing: 1.5px; margin-left: 2.5mm;">
                            (PREDIKAT {{ strtoupper($nilai->grade) }})
                        </span>
                    @endif
                </td>
                <td style="width: 45mm; vertical-align: middle; padding-left: 5mm;">
                    <div style="border-top: 1.2px solid #b48327; height: 1px;"></div>
                </td>
            </tr>
        </table>

        {{-- Tanda tangan & QR --}}
        <table class="pengesahan-sertifikat" style="width: 100%; margin-top: 2.5mm;">
            <tr>
                {{-- MoT / Penandatangan Kiri --}}
                <td style="width: 38%; text-align: center; vertical-align: top; font-size: 9.5pt; color: #1e293b;">
                    Karanganyar, {{ $tanggalTerbit }}<br>
                    <b>{{ $jabatanKiri }}</b>
                    <div style="height: 15mm;">
                        @if($signatureMot)
                            <img src="{{ $signatureMot }}" style="height: 14.5mm; max-width: 55mm; display: block; margin: 0.3mm auto 0;" alt="Ttd MoT">
                        @endif
                    </div>
                    <b><u>{{ $namaKiri }}</u></b><br>
                    <span style="font-size: 8.5pt; color: #475569;">{{ $keteranganKiri }}</span>
                </td>

                {{-- QR Center --}}
                <td style="width: 24%; text-align: center; vertical-align: middle;">
                    @if(isset($qrPng) && $qrPng)
                        <div style="display: inline-block; padding: 1.2mm; background: #ffffff; border: 1px solid #e2e8f0; ">
                            <img src="{{ $qrPng }}" style="width: 21mm; height: 21mm; display: block; margin: 0 auto;" alt="QR Code">
                        </div>
                    @endif
                    <div style="font-size: 7.5pt; color: #64748b; margin-top: 1.2mm;">
                        Verifikasi Sertifikat<br>
                        @if($nilai->verification_hash)
                            <span style="font-family: monospace; color: #334155;">{{ substr($nilai->verification_hash, 0, 16) }}</span>
                        @else
                            Kode verifikasi belum tersedia.
                        @endif
                    </div>
                </td>

                {{-- Ketua MPKSDI / Penandatangan Kanan --}}
                <td style="width: 38%; text-align: center; vertical-align: top; font-size: 9.5pt; color: #1e293b;">
                    Karanganyar, {{ $tanggalTerbit }}<br>
                    <b>{{ $jabatanKanan }}</b>
                    <div style="height: 15mm;">
                        @if($signatureKetua)
                            <img src="{{ $signatureKetua }}" style="height: 14.5mm; max-width: 55mm; display: block; margin: 0.3mm auto 0;" alt="Ttd Ketua">
                        @endif
                    </div>
                    <b><u>{{ $namaKanan }}</u></b><br>
                    <span style="font-size: 8.5pt; color: #475569;">{{ $nbmKanan }}</span>
                </td>
            </tr>
        </table>

    </div>

@endif
@if($sisi === 'duplex')
    <div class="page-break"></div>
@endif
@if($sisi !== 'depan')
    <div>
        <div style="text-align: center;">
            <div style="font-weight: bold; font-size: 9pt; color: #0f2942;">
                PIMPINAN DAERAH MUHAMMADIYAH KABUPATEN KARANGANYAR
            </div>
            <div style="font-size: 8pt; color: #005c8a;">
                MAJELIS PEMBINAAN KADER DAN SUMBER DAYA INSANI
            </div>
            <h1 class="serif transkrip-judul">Transkrip Capaian Kompetensi</h1>
            <div>Lampiran Sertifikat Nomor: <b>{{ $event->generateNomorSertifikat($peserta->id) }}</b></div>
            <div>{{ $event->nama_event }}</div>
        </div>
        <div class="aksen"></div>

        <table class="grid-table" style="table-layout: fixed;">
            <tr>
                <th style="width: 14%; text-align: left;">Nama lengkap</th><td style="width: 36%;">{{ $peserta->anggota->nama_lengkap }}</td>
                <th style="width: 14%; text-align: left;">Cabang (PCM)</th><td style="width: 36%;">{{ $peserta->anggota->pcm ?: ($peserta->anggota->kecamatan ?: '-') }}</td>
            </tr>
            <tr>
                <th style="text-align: left;">NBM</th><td>{{ $peserta->anggota->nbm ?: '-' }}</td>
                <th style="text-align: left;">Nomor peserta</th><td>{{ sprintf('%03d', $peserta->id) }}</td>
            </tr>
        </table>

        <table class="grid-table rekap-transkrip">
            <thead>
                <tr><th>Posttest</th><th>Psikomotor</th><th>Afektif</th><th>Nilai Akhir</th><th>Status Kelulusan</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ number_format((float) ($nilai->nilai_posttest ?? 0), 1) }}</td>
                    <td>{{ number_format((float) ($nilai->nilai_psikomotor ?? 0), 1) }}</td>
                    <td>{{ number_format((float) ($nilai->nilai_afektif ?? 0), 1) }}</td>
                    <td><b>{{ number_format((float) ($nilai->nilai_akhir ?? 0), 1) }}</b></td>
                    <td>{{ $statusTeks }}</td>
                </tr>
            </tbody>
        </table>

        <table class="grid-table">
            <thead>
                <tr>
                    <th style="width: 7%; text-align: center;">No</th>
                    <th style="width: 45%; text-align: left;">Mata Pembinaan / Materi Sesi</th>
                    <th style="width: 28%; text-align: left;">Narasumber</th>
                    <th style="width: 20%; text-align: center;">Durasi Aktual</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sesiList as $idx => $s)
                    @php
                        $menit = ($s->jam_mulai && $s->jam_selesai)
                            ? max(0, (strtotime($s->jam_selesai) - strtotime($s->jam_mulai)) / 60)
                            : (($s->waktu_mulai && $s->waktu_selesai) ? max(0, $s->waktu_mulai->diffInMinutes($s->waktu_selesai)) : null);
                        $durasiText = $menit !== null ? ($menit . ' menit') : '-';
                        $namaMateri = $s->judul_materi ?: ($s->nama_sesi ?: 'Sesi Materi Perkaderan');
                        $pemateriText = $s->pemateri ?: ($event->fasilitator->first()?->name ?? 'Tim Instruktur MPKSDI');
                    @endphp
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td><b>{{ $namaMateri }}</b></td>
                        <td>{{ $pemateriText }}</td>
                        <td style="text-align: center;">{{ $durasiText }}</td>
                    </tr>
                @empty
                    <tr>
                        <td style="text-align: center;">1</td>
                        <td><b>Kontrak Belajar &amp; Orientasi Baitul Arqam</b></td>
                        <td>Tim Instruktur MPKSDI</td>
                        <td style="text-align: center;">120 menit</td>
                    </tr>
                    <tr>
                        <td style="text-align: center;">2</td>
                        <td><b>Pedoman Hidup Islami Warga Muhammadiyah (PHIWM)</b></td>
                        <td>Drs. H. Sriyanto, M.Pd.</td>
                        <td style="text-align: center;">105 menit</td>
                    </tr>
                    <tr>
                        <td style="text-align: center;">3</td>
                        <td><b>Matan Keyakinan dan Cita-cita Hidup Muhammadiyah (MKCHM)</b></td>
                        <td>Dr. Muhammad Ihsan, M.Ag.</td>
                        <td style="text-align: center;">225 menit</td>
                    </tr>
                    <tr>
                        <td style="text-align: center;">4</td>
                        <td><b>Rencana Tindak Lanjut (RTL) &amp; Penutupan</b></td>
                        <td>Ketua PDM Karanganyar</td>
                        <td style="text-align: center;">75 menit</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background: #eaf0f5; font-weight: bold;">
                    <td colspan="3" style="padding: 4px 6px; border: 1px solid #cbd5e1; text-align: right;">Total Durasi Tercatat:</td>
                    <td style="padding: 4px 4px; border: 1px solid #cbd5e1; text-align: center; color: #0f2942;">{{ $totalMenit }} menit</td>
                </tr>
            </tfoot>
        </table>

        <div class="pengesahan-sertifikat" style="margin-left: 65%; text-align: center;">
            Karanganyar, {{ $tanggalTerbit }}<br>
            <b>{{ $jabatanKanan }}</b>
            <div style="height: 12mm;">
                @if($signatureKetua)
                    <img src="{{ $signatureKetua }}" style="height: 11.5mm; max-width: 43mm;" alt="Tanda tangan ketua">
                @endif
            </div>
            <b><u>{{ $namaKanan }}</u></b><br>
            <span style="font-size: 7.5pt; color: #475569;">{{ $nbmKanan }}</span>
        </div>
    </div>
@endif
