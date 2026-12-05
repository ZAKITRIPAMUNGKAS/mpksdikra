<?php

namespace Tests\Feature;

use App\Exports\LaporanEventExport;
use App\Models\Absensi;
use App\Models\AfektifButir;
use App\Models\AfektifJawaban;
use App\Models\AfektifSubAspek;
use App\Models\Anggota;
use App\Models\Event;
use App\Models\EventPeserta;
use App\Models\EventSesi;
use App\Models\Keaktifan;
use App\Models\PenilaianAkhir;
use App\Models\PsikomotorNilai;
use App\Models\PsikomotorTemplate;
use App\Models\User;
use App\Services\NilaiService;
use App\Services\QrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventBobotAndBeritaAcaraTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_mengaktifkan_penilaian_tanpa_praktik_dan_menghitung_ulang(): void
    {
        $admin = $this->createAdmin();
        $data = [
            'nama_event' => 'BA Tanpa Praktik', 'tanggal_mulai' => '2026-12-05', 'tanggal_selesai' => '2026-12-06',
            'status' => 'selesai', 'bobot_kognitif' => 0.35, 'bobot_psikomotor' => 0.40, 'bobot_afektif' => 0.25,
        ];
        $event = Event::create($data + ['created_by' => $admin->id]);
        $anggota = Anggota::factory()->create();
        $kunci = ['event_id' => $event->id, 'anggota_id' => $anggota->id];
        $peserta = EventPeserta::create($kunci + ['qr_token' => app(QrService::class)->generateToken(), 'status_aktif' => true]);
        $nilai = PenilaianAkhir::create($kunci + ['nilai_pretest' => 40, 'nilai_posttest' => 80]);
        $aspek = AfektifSubAspek::create(['event_id' => $event->id, 'nama_sub_aspek' => 'Sikap', 'urutan' => 1, 'aktif' => true]);
        $butir = AfektifButir::create(['sub_aspek_id' => $aspek->id, 'teks_butir' => 'Disiplin', 'is_positif' => true, 'urutan' => 1]);
        AfektifJawaban::create($kunci + ['butir_id' => $butir->id, 'skor' => 3]);
        foreach (range(1, 4) as $i) {
            $sesi = EventSesi::create(['event_id' => $event->id, 'nama_sesi' => 'Materi '.$i, 'urutan' => $i, 'jenis' => 'materi']);
            if ($i < 4) {
                Absensi::create($kunci + ['sesi_id' => $sesi->id, 'waktu_scan' => now(), 'scanned_by' => $admin->id, 'metode' => 'qr']);
            }
        }
        for ($i = 0; $i < 5; $i++) {
            Keaktifan::create($kunci + ['jenis' => 'tanya', 'dicatat_oleh' => $admin->id]);
        }

        $pengaturan = route('admin.events.update', $event);
        $this->actingAs($admin)->put($pengaturan, $data + ['penilaian_tanpa_praktik' => 1])
            ->assertRedirect(route('admin.events.show', $event));

        $this->assertTrue($event->refresh()->penilaian_tanpa_praktik);
        $this->assertSame('65.00', $nilai->refresh()->nilai_psikomotor);
        $this->assertSame('67.00', $nilai->nilai_akhir);
        $this->assertSame('Lulus Bersyarat', $nilai->status_kelulusan);
        $this->get(route('admin.events.edit', $event))->assertOk()
            ->assertSee('name="penilaian_tanpa_praktik"', false)->assertSee('value="1" selected', false);
        $this->get(route('admin.events.ranking', $event))->assertOk()
            ->assertSee('60% Presensi + 40% Keaktifan')->assertSee('5% dari NA')->assertSee('67.00');
        $this->get(route('admin.events.presentasi', $event))->assertOk()
            ->assertSee('60% Presensi + 40% Keaktifan')->assertSee('85% rata-rata Pretest dan Posttest');

        $this->post(route('admin.events.akses-isian', [$event, 'afektif']), ['status' => 'nonaktif'])->assertRedirect();
        $this->assertSame('62.84', $nilai->refresh()->nilai_akhir);
        $this->assertStringContainsString('5% dari NA', (new LaporanEventExport($event->id))->view()->render());

        $this->post(route('admin.events.akses-isian', [$event, 'afektif']), ['status' => 'aktif'])->assertRedirect();
        $this->postJson(route('admin.events.absensi.process', $event), [
            'qr_code' => app(QrService::class)->payload($peserta), 'sesi_id' => $sesi->id,
        ])->assertOk()->assertJsonPath('status', 'success');
        $this->assertSame('80.00', $nilai->refresh()->nilai_psikomotor);
        $this->assertSame('72.00', $nilai->nilai_akhir);

        $this->post(route('admin.events.sesi.store', $event), ['nama_sesi' => 'Sesi tambahan', 'jenis' => 'sholat'])->assertRedirect();
        $this->assertSame('68.00', $nilai->refresh()->nilai_psikomotor);
        foreach ($event->sesi()->get() as $sesi) {
            $this->delete(route('admin.events.sesi.destroy', [$event, $sesi]))->assertRedirect();
        }
        $this->assertSame('0.00', $nilai->refresh()->nilai_kehadiran);
        $this->assertSame('20.00', $nilai->nilai_psikomotor);

        $this->put($pengaturan, $data + ['penilaian_tanpa_praktik' => 0])->assertRedirect();
        $this->assertFalse($event->refresh()->penilaian_tanpa_praktik);
        $this->assertSame('0.00', $nilai->refresh()->nilai_psikomotor);
        $this->assertSame('47.35', $nilai->nilai_akhir);
    }

    public function test_ngain_membedakan_peringkat_ketika_rubrik_kosong_dan_presensi_berbeda(): void
    {
        $admin = $this->createAdmin();
        $event = Event::create([
            'nama_event' => 'Audit Nilai', 'tanggal_mulai' => now(), 'tanggal_selesai' => now(),
            'status' => 'selesai', 'created_by' => $admin->id,
            'bobot_kognitif' => 0.35, 'bobot_psikomotor' => 0.40, 'bobot_afektif' => 0.25,
        ]);
        $sesi = collect(range(1, 4))->map(fn ($i) => EventSesi::create([
            'event_id' => $event->id, 'nama_sesi' => 'Materi '.$i, 'urutan' => $i, 'jenis' => 'materi',
        ]));
        PsikomotorTemplate::create(['event_id' => $event->id, 'nama_aspek' => 'Praktik salat', 'jenis' => 'ibadah', 'skor_maks' => 4]);
        $aspek = AfektifSubAspek::create(['event_id' => $event->id, 'nama_sub_aspek' => 'Sikap', 'urutan' => 1, 'aktif' => true]);
        $butir = AfektifButir::create(['sub_aspek_id' => $aspek->id, 'teks_butir' => 'Disiplin', 'is_positif' => true, 'urutan' => 1]);

        $peserta = collect([40 => 3, 60 => 4])->map(function ($jumlahHadir, $pretest) use ($admin, $event, $sesi, $butir) {
            $anggota = Anggota::factory()->create();
            $kunci = ['event_id' => $event->id, 'anggota_id' => $anggota->id];
            EventPeserta::create($kunci + ['qr_token' => app(QrService::class)->generateToken(), 'status_aktif' => true]);
            PenilaianAkhir::create($kunci + ['nilai_pretest' => $pretest, 'nilai_posttest' => 80]);
            AfektifJawaban::create($kunci + ['butir_id' => $butir->id, 'skor' => 3]);
            foreach ($sesi->take($jumlahHadir) as $item) {
                Absensi::create($kunci + ['sesi_id' => $item->id, 'waktu_scan' => now(), 'scanned_by' => $admin->id, 'metode' => 'qr']);
            }
            for ($i = 0; $i < 5; $i++) {
                Keaktifan::create($kunci + ['jenis' => 'tanya', 'dicatat_oleh' => $admin->id]);
            }

            return $anggota->id;
        });

        [$pertama, $kedua] = app(NilaiService::class)->rankingAktif($event)->all();
        $this->assertSame($peserta[40], $pertama->anggota_id);
        $this->assertSame($peserta[60], $kedua->anggota_id);
        $this->assertSame(['75.00', '100.00'], [$pertama->nilai_kehadiran, $kedua->nilai_kehadiran]);
        $this->assertSame(['Lulus Bersyarat', 'Lulus'], [$pertama->status_kelulusan, $kedua->status_kelulusan]);
        $this->assertSame([0.667, 0.5], [$pertama->n_gain, $kedua->n_gain]);
        $this->assertSame(['0.00', '0.00'], [$pertama->nilai_psikomotor, $kedua->nilai_psikomotor]);
        $this->assertSame(['47.35', '45.60'], [$pertama->nilai_akhir, $kedua->nilai_akhir]);

        $this->actingAs($admin)->get(route('admin.events.ranking', $event))->assertOk()
            ->assertSee('35% Kognitif')->assertSee('40% Psikomotor')->assertSee('10,5% dari NA');

        $rubrikOutbound = PsikomotorTemplate::create(['event_id' => $event->id, 'nama_aspek' => 'Kerja sama', 'jenis' => 'outbound', 'skor_maks' => 4]);
        PsikomotorNilai::create([
            'event_id' => $event->id, 'anggota_id' => $peserta[40], 'template_id' => $rubrikOutbound->id,
            'skor' => 4, 'dinilai_oleh' => $admin->id,
        ]);
        $teratas = app(NilaiService::class)->rankingAktif($event)->first();
        $this->assertSame('50.00', $teratas->nilai_psikomotor);
        $this->assertSame('65.35', $teratas->nilai_akhir);

        $event->update(['afektif_status' => 'nonaktif']);
        $rumusExcel = (new LaporanEventExport($event->id))->view()->render();
        $this->assertStringContainsString('46,67% Kognitif', $rumusExcel);
        $this->assertStringContainsString('53,33% Psikomotor', $rumusExcel);
        $this->assertStringContainsString('14% dari NA', $rumusExcel);
        $this->assertStringNotContainsString('25% Afektif', $rumusExcel);
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'status' => 'aktif',
        ]);
    }

    public function test_event_creation_normalizes_and_stores_custom_bobot(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post(route('admin.events.store'), [
            'nama_event' => 'Baitul Arqam Pimpinan Cabang',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2026-11-02',
            'lokasi' => 'Pusdiklat Karanganyar',
            'status' => 'persiapan',
            'bobot_kognitif' => 45,
            'bobot_psikomotor' => 25,
            'bobot_afektif' => 30,
            'bobot_keaktifan' => 0,
        ]);

        $response->assertRedirect();

        $event = Event::where('nama_event', 'Baitul Arqam Pimpinan Cabang')->first();
        $this->assertNotNull($event);
        $this->assertEquals(0.45, $event->bobot_kognitif);
        $this->assertEquals(0.25, $event->bobot_psikomotor);
        $this->assertEquals(0.30, $event->bobot_afektif);
        $this->assertEquals(0.00, $event->bobot_keaktifan);
    }

    public function test_nilai_service_calculates_final_score_with_event_custom_weights(): void
    {
        $admin = $this->createAdmin();

        $event = Event::create([
            'nama_event' => 'BA Custom Bobot',
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2026-10-02',
            'status' => 'selesai',
            'created_by' => $admin->id,
            'bobot_kognitif' => 0.60,
            'bobot_psikomotor' => 0.20,
            'bobot_afektif' => 0.20,
            'bobot_keaktifan' => 0.00,
        ]);

        $user = User::factory()->create(['role' => 'anggota', 'status' => 'aktif']);
        $anggota = Anggota::factory()->create(['user_id' => $user->id]);

        EventPeserta::create([
            'event_id' => $event->id,
            'anggota_id' => $anggota->id,
            'qr_token' => app(QrService::class)->generateToken(),
        ]);

        // Component scores in PenilaianAkhir:
        // Pretest 100 & Posttest 100 -> Kognitif = 100
        // Psikomotor 80 & Keaktifan 80 -> Psikomotor = 80
        // Afektif = 60
        // Expected with custom weights (0.60, 0.20, 0.20):
        // 100 * 0.6 + 80 * 0.2 + 60 * 0.2 = 60 + 16 + 12 = 88.0
        // (Default 0.40, 0.35, 0.25 would have yielded: 40 + 28 + 15 = 83.0)
        PenilaianAkhir::create([
            'event_id' => $event->id,
            'anggota_id' => $anggota->id,
            'nilai_pretest' => 100,
            'nilai_posttest' => 100,
            'nilai_kognitif' => 100,
            'nilai_psikomotor' => 80,
            'nilai_afektif' => 60,
            'nilai_keaktifan' => 80,
            'nilai_kehadiran' => 100,
            'nilai_akhir' => 0,
            'lulus' => true,
        ]);

        $nilaiService = app(NilaiService::class);
        $nilaiService->hitungNilaiAkhirDanRanking($event, [$anggota->id]);

        $penilaian = PenilaianAkhir::where('event_id', $event->id)
            ->where('anggota_id', $anggota->id)
            ->first();

        $this->assertEquals(88.0, (float) $penilaian->nilai_akhir);

        $event->update(['afektif_status' => 'tutup']);
        $nilaiService->hitungNilaiAkhirDanRanking($event, [$anggota->id]);
        $this->assertEquals(88.0, (float) $penilaian->fresh()->nilai_akhir);

        $event->update(['afektif_status' => 'nonaktif']);
        $nilaiService->hitungNilaiAkhirDanRanking($event, [$anggota->id]);
        $this->assertEquals(95.0, (float) $penilaian->fresh()->nilai_akhir);
    }

    public function test_academic_weights_keep_zero_and_use_one_unit_for_the_whole_set(): void
    {
        $data = [
            'nama_event' => 'BA Bobot Nol',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2026-11-02',
            'status' => 'persiapan',
            'bobot_kognitif' => 0,
            'bobot_psikomotor' => 1,
            'bobot_afektif' => 99,
        ];

        $this->actingAs($this->createAdmin())
            ->post(route('admin.events.store'), $data)
            ->assertSessionHasNoErrors();

        $event = Event::where('nama_event', $data['nama_event'])->firstOrFail();
        $this->assertSame(0.0, $event->bobot_kognitif);
        $this->assertSame(0.01, $event->bobot_psikomotor);
        $this->assertSame(0.99, $event->bobot_afektif);

        $this->put(route('admin.events.update', $event), array_replace($data, [
            'bobot_psikomotor' => 0.75,
            'bobot_afektif' => 0.25,
        ]))->assertSessionHasNoErrors();
        $this->assertSame(0.0, $event->fresh()->bobot_kognitif);
        $this->assertSame(0.75, $event->fresh()->bobot_psikomotor);

        $this->put(route('admin.events.update', $event), array_replace($data, [
            'bobot_afektif' => 98,
        ]))->assertSessionHasErrors('bobot_kognitif');
        $this->assertSame(0.75, $event->fresh()->bobot_psikomotor);
    }

    public function test_admin_can_download_berita_acara_pdf(): void
    {
        $admin = $this->createAdmin();

        $event = Event::create([
            'nama_event' => 'Baitul Arqam Yudisium Test',
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2026-10-02',
            'status' => 'selesai',
            'lokasi' => 'Gedung Dakwah Karanganyar',
            'created_by' => $admin->id,
        ]);

        $user = User::factory()->create(['role' => 'anggota', 'status' => 'aktif']);
        $anggota = Anggota::factory()->create(['user_id' => $user->id, 'nama_lengkap' => 'Kader Teladan']);

        EventPeserta::create([
            'event_id' => $event->id,
            'anggota_id' => $anggota->id,
            'qr_token' => app(QrService::class)->generateToken(),
        ]);

        PenilaianAkhir::create([
            'event_id' => $event->id,
            'anggota_id' => $anggota->id,
            'nilai_kognitif' => 90,
            'nilai_psikomotor' => 90,
            'nilai_afektif' => 90,
            'nilai_keaktifan' => 90,
            'nilai_kehadiran' => 100,
            'nilai_akhir' => 90,
            'predikat' => 'Sangat Baik',
            'ranking' => 1,
            'lulus' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.events.berita-acara', $event));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('berita-acara-yudisium-baitul-arqam-yudisium-test.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_berita_acara_access_is_restricted_to_admin(): void
    {
        $admin = $this->createAdmin();
        $event = Event::create([
            'nama_event' => 'BA Restrict Test',
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2026-10-02',
            'status' => 'selesai',
            'lokasi' => 'Pusdiklat',
            'created_by' => $admin->id,
        ]);

        // Guest redirected to login
        $guestResponse = $this->get(route('admin.events.berita-acara', $event));
        $guestResponse->assertRedirect(route('login'));

        // Anggota gets 403
        $anggotaUser = User::factory()->create(['role' => 'anggota', 'status' => 'aktif']);
        $anggotaResponse = $this->actingAs($anggotaUser)->get(route('admin.events.berita-acara', $event));
        $anggotaResponse->assertForbidden();
    }
}
