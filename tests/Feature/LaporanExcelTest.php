<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Anggota;
use App\Models\Event;
use App\Models\EventPeserta;
use App\Models\PenilaianAkhir;
use App\Models\PesertaTesMulai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LaporanExcelTest extends TestCase
{
    use RefreshDatabase;

    public function test_unduh_xlsx_mempertahankan_tipe_data_dan_cocok_dengan_ranking_kedua_mode(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $event = Event::create([
            'nama_event' => 'BA Audit Excel', 'tanggal_mulai' => '2026-12-05', 'tanggal_selesai' => '2026-12-06',
            'status' => 'selesai', 'created_by' => $admin->id,
            'bobot_kognitif' => 0.35, 'bobot_psikomotor' => 0.40, 'bobot_afektif' => 0.25,
        ]);
        $anggota = Anggota::factory()->create([
            'nama_lengkap' => '=1+1', 'nbm' => '001234567890123456', 'nik' => '3313999988887777',
        ]);
        $kunci = ['event_id' => $event->id, 'anggota_id' => $anggota->id];
        EventPeserta::create($kunci + ['status_aktif' => true, 'qr_token' => Str::random(32)]);
        $scored = PenilaianAkhir::create($kunci + ['nilai_pretest' => 40.23, 'nilai_posttest' => 80, 'nilai_akhir' => 1]);
        PesertaTesMulai::create($kunci + ['tipe' => 'pretest', 'sumber' => 'manual', 'waktu_mulai' => now(), 'waktu_selesai' => now()]);
        $pembanding = Anggota::factory()->create(['nama_lengkap' => 'Peserta Pembanding']);
        $kunciPembanding = ['event_id' => $event->id, 'anggota_id' => $pembanding->id];
        EventPeserta::create($kunciPembanding + ['status_aktif' => true, 'qr_token' => Str::random(32)]);
        PenilaianAkhir::create($kunciPembanding + ['nilai_pretest' => 60, 'nilai_posttest' => 60]);

        foreach (range(1, 3) as $i) {
            $sesi = $event->sesi()->create(['nama_sesi' => 'Materi '.$i, 'jenis' => 'materi', 'urutan' => $i]);
            $presensi = ['sesi_id' => $sesi->id, 'waktu_scan' => now(), 'scanned_by' => $admin->id, 'metode' => 'manual'];
            Absensi::create($kunciPembanding + $presensi);
            if ($i <= 2) {
                Absensi::create($kunci + $presensi);
            }
        }
        $nonaktif = Anggota::factory()->create(['nama_lengkap' => 'Peserta Nonaktif']);
        EventPeserta::create(['event_id' => $event->id, 'anggota_id' => $nonaktif->id, 'status_aktif' => false, 'qr_token' => Str::random(32)]);

        foreach ([false, true] as $tanpaPraktik) {
            $event->update(['penilaian_tanpa_praktik' => $tanpaPraktik]);
            $ranking = $this->actingAs($admin)->get(route('admin.events.ranking', $event))->assertOk()->viewData('ranking');
            $unduhan = $this->get(route('admin.events.exportExcel', $event))->assertOk()
                ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $path = $unduhan->baseResponse->getFile()->getPathname();
            try {
                $workbook = IOFactory::load($path);
                $sheet = $workbook->getActiveSheet();
                $row = $tanpaPraktik ? 12 : 11;
                $this->assertSame([
                    'judul psikomotor' => $tanpaPraktik ? 'Psikomotor' : 'Praktik',
                    'NBM' => '001234567890123456', 'tipe NBM' => DataType::TYPE_STRING,
                    'nama' => '=1+1', 'tipe nama' => DataType::TYPE_STRING,
                    'pretest' => 40.23, 'N-Gain' => 0.665,
                    'presensi numerik' => 0.6667, 'presensi ditampilkan' => '66.67%',
                ], [
                    'judul psikomotor' => $sheet->getCell('K10')->getValue(),
                    'NBM' => $sheet->getCell('B'.$row)->getValue(), 'tipe NBM' => $sheet->getCell('B'.$row)->getDataType(),
                    'nama' => $sheet->getCell('C'.$row)->getValue(), 'tipe nama' => $sheet->getCell('C'.$row)->getDataType(),
                    'pretest' => $sheet->getCell('G'.$row)->getValue(), 'N-Gain' => $sheet->getCell('I'.$row)->getValue(),
                    'presensi numerik' => $sheet->getCell('M'.$row)->getValue(), 'presensi ditampilkan' => $sheet->getCell('M'.$row)->getFormattedValue(),
                ]);
                $this->assertSame('fef3c7', strtolower($sheet->getStyle('G'.$row)->getFill()->getStartColor()->getRGB()));
                $this->assertSame($tanpaPraktik ? 33.69 : 26.58, $sheet->getCell('N'.$row)->getValue());
                foreach ($ranking as $index => $peserta) {
                    $baris = 11 + $index;
                    $this->assertEquals($peserta->ranking, $sheet->getCell('A'.$baris)->getValue());
                    $this->assertSame($peserta->anggota->nama_lengkap, $sheet->getCell('C'.$baris)->getValue());
                    $this->assertEquals((float) $peserta->nilai_akhir, $sheet->getCell('N'.$baris)->getValue());
                    $this->assertEquals((float) $peserta->nilai_psikomotor, $sheet->getCell('K'.$baris)->getValue());
                    $this->assertSame($peserta->status_kelulusan, $sheet->getCell('O'.$baris)->getValue());
                }
                $this->assertStringContainsString($tanpaPraktik ? '60% Presensi + 40% Keaktifan' : '90% Praktik + 10% Keaktifan', $sheet->getCell('A14')->getValue());
                $teks = implode(' ', array_map(fn (array $row) => implode(' ', $row), $sheet->toArray(calculateFormulas: false)));
                $this->assertStringNotContainsString('Peserta Nonaktif', $teks);
                $this->assertStringNotContainsString('3313999988887777', $teks);
                $workbook->disconnectWorksheets();
            } finally {
                unlink($path);
            }
        }

        $this->assertSame('1.00', $scored->refresh()->nilai_akhir);
        $this->actingAs(User::factory()->create(['role' => 'fasilitator', 'status' => 'aktif']))
            ->get(route('admin.events.exportExcel', $event))->assertForbidden();
    }
}
