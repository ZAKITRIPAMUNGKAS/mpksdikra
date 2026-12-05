<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Anggota;
use App\Models\Event;
use App\Models\EventPeserta;
use App\Models\EventSesi;
use App\Models\PenilaianAkhir;
use App\Models\SesiTes;
use App\Models\User;
use App\Services\QrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbsensiTest extends TestCase
{
    use RefreshDatabase;

    private function setupEvent(int $sesiCount = 3): array
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $event = Event::create([
            'nama_event' => 'BA Test',
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2026-09-03',
            'status' => 'berlangsung',
            'created_by' => $admin->id,
        ]);

        for ($i = 1; $i <= $sesiCount; $i++) {
            EventSesi::create([
                'event_id' => $event->id,
                'nama_sesi' => "Sesi $i",
                'jenis' => 'materi',
                'urutan' => $i,
            ]);
        }

        $anggotaUser = User::factory()->create(['role' => 'anggota', 'status' => 'aktif']);
        $anggota = Anggota::factory()->create(['user_id' => $anggotaUser->id]);
        $ep = EventPeserta::create([
            'event_id' => $event->id,
            'anggota_id' => $anggota->id,
            'qr_token' => app(QrService::class)->generateToken(),
        ]);

        return [$admin, $event, $anggota, $ep];
    }

    public function test_qr_scan_records_attendance_once(): void
    {
        [$admin, $event, $anggota, $ep] = $this->setupEvent(3);
        $sesi = $event->sesi()->first();

        $qr = app(QrService::class)->payload($ep);

        $this->actingAs($admin)
            ->postJson(route('admin.events.absensi.process', $event), [
                'qr_code' => $qr,
                'sesi_id' => $sesi->id,
            ])
            ->assertOk()
            ->assertJson(['status' => 'success', 'nama' => $anggota->nama_lengkap]);

        $this->assertDatabaseHas('absensi', [
            'event_id' => $event->id,
            'sesi_id' => $sesi->id,
            'anggota_id' => $anggota->id,
            'metode' => 'qr',
        ]);
    }

    public function test_scan_dan_daftar_hadir_menyertakan_foto_peserta(): void
    {
        [$admin, $event, $anggota, $ep] = $this->setupEvent(1);
        $sesi = $event->sesi()->first();
        $fotoUrl = route('foto.anggota', $anggota);

        $scan = $this->actingAs($admin)
            ->postJson(route('admin.events.absensi.process', $event), [
                'qr_code' => app(QrService::class)->payload($ep),
                'sesi_id' => $sesi->id,
            ])
            ->assertOk()
            ->json();
        $this->assertStringStartsWith($fotoUrl, $scan['foto']);

        $recent = $this->actingAs($admin)
            ->getJson(route('admin.events.absensi.recent', [$event, $sesi]))
            ->assertOk()
            ->json('records.0');
        $this->assertSame($anggota->nama_lengkap, $recent['nama']);
        $this->assertStringStartsWith($fotoUrl, $recent['foto']);

        $this->actingAs($admin)
            ->get(route('admin.events.absensi.scan', [$event, $sesi]))
            ->assertOk()
            ->assertSee('data-foto-hadir', false);
    }

    public function test_duplicate_scan_rejected(): void
    {
        [$admin, $event, $anggota, $ep] = $this->setupEvent();
        $sesi = $event->sesi()->first();
        $qr = app(QrService::class)->payload($ep);

        $this->actingAs($admin)->postJson(route('admin.events.absensi.process', $event), ['qr_code' => $qr, 'sesi_id' => $sesi->id])->assertOk();
        $second = $this->actingAs($admin)->postJson(route('admin.events.absensi.process', $event), ['qr_code' => $qr, 'sesi_id' => $sesi->id]);

        $second->assertOk()->assertJson(['status' => 'duplicate']);
        $this->assertSame(1, Absensi::where('sesi_id', $sesi->id)->where('anggota_id', $anggota->id)->count());
    }

    public function test_invalid_qr_rejected(): void
    {
        [$admin, $event] = $this->setupEvent();
        $sesi = $event->sesi()->first();

        $this->actingAs($admin)
            ->postJson(route('admin.events.absensi.process', $event), [
                'qr_code' => base64_encode(json_encode(['e' => $event->id, 'a' => 999, 't' => 'x', 's' => 'forged'])),
                'sesi_id' => $sesi->id,
            ])
            ->assertStatus(422)
            ->assertJson(['status' => 'error']);
    }

    public function test_manual_attendance_by_admin(): void
    {
        [$admin, $event, $anggota, $ep] = $this->setupEvent();
        $sesi = $event->sesi()->first();

        $this->actingAs($admin)
            ->postJson(route('admin.events.absensi.manual', $event), [
                'anggota_id' => $anggota->id,
                'sesi_id' => $sesi->id,
            ])
            ->assertOk()
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('absensi', ['sesi_id' => $sesi->id, 'anggota_id' => $anggota->id, 'metode' => 'manual']);
    }

    public function test_attendance_percentage_and_graduation_status(): void
    {
        [$admin, $event, $anggota, $ep] = $this->setupEvent(4);
        $qr = app(QrService::class)->payload($ep);

        foreach ($event->sesi()->take(3)->get() as $sesi) {
            $this->actingAs($admin)->postJson(route('admin.events.absensi.process', $event), ['qr_code' => $qr, 'sesi_id' => $sesi->id])->assertOk();
        }

        $p = PenilaianAkhir::where('event_id', $event->id)->where('anggota_id', $anggota->id)->first();
        $this->assertSame('75.00', $p->nilai_kehadiran);
        $this->assertSame('Lulus Bersyarat', $p->status_kelulusan);
    }

    public function test_full_attendance_yields_lulus_status_on_scan(): void
    {
        [$admin, $event, $anggota, $ep] = $this->setupEvent(2);
        $qr = app(QrService::class)->payload($ep);

        foreach ($event->sesi()->get() as $sesi) {
            $this->actingAs($admin)->postJson(route('admin.events.absensi.process', $event), ['qr_code' => $qr, 'sesi_id' => $sesi->id])->assertOk();
        }

        // Tanpa membuka halaman ranking, status_kelulusan harus sudah ikut ter-update
        $p = PenilaianAkhir::where('event_id', $event->id)->where('anggota_id', $anggota->id)->first();
        $this->assertSame('100.00', $p->nilai_kehadiran);
        $this->assertSame('Lulus', $p->status_kelulusan);
    }

    public function test_scan_presensi_penuh_tetap_memeriksa_posttest(): void
    {
        [$admin, $event, $anggota, $ep] = $this->setupEvent(1);
        SesiTes::create(['event_id' => $event->id, 'tipe' => 'posttest', 'durasi_menit' => 30, 'is_aktif' => true]);

        $this->actingAs($admin)->postJson(route('admin.events.absensi.process', $event), [
            'qr_code' => app(QrService::class)->payload($ep), 'sesi_id' => $event->sesi()->firstOrFail()->id,
        ])->assertOk()->assertJsonPath('status', 'success');

        $nilai = PenilaianAkhir::where('event_id', $event->id)->where('anggota_id', $anggota->id)->sole();
        $this->assertSame('100.00', $nilai->nilai_kehadiran);
        $this->assertSame('Lulus Bersyarat', $nilai->status_kelulusan);
    }

    public function test_perubahan_jumlah_sesi_menyegarkan_status_pada_mode_standar(): void
    {
        [$admin, $event, $anggota, $ep] = $this->setupEvent(1);
        $awal = $event->sesi()->firstOrFail();
        $this->actingAs($admin)->postJson(route('admin.events.absensi.process', $event), [
            'qr_code' => app(QrService::class)->payload($ep), 'sesi_id' => $awal->id,
        ])->assertOk();
        $nilai = PenilaianAkhir::where('event_id', $event->id)->where('anggota_id', $anggota->id)->sole();

        $this->post(route('admin.events.sesi.store', $event), ['nama_sesi' => 'Sesi Tambahan', 'jenis' => 'materi'])->assertRedirect();
        $this->assertSame('50.00', $nilai->refresh()->nilai_kehadiran);
        $this->assertSame('Tidak Lulus', $nilai->status_kelulusan);

        $this->delete(route('admin.events.sesi.destroy', [$event, $awal]))->assertRedirect();
        $this->delete(route('admin.events.sesi.destroy', [$event, $event->sesi()->sole()]))->assertRedirect();
        $this->assertSame('0.00', $nilai->refresh()->nilai_kehadiran);
        $this->assertSame('Tidak Lulus', $nilai->status_kelulusan);
    }

    public function test_admin_can_cancel_or_void_attendance(): void
    {
        [$admin, $event, $anggota, $ep] = $this->setupEvent(2);
        $sesiList = $event->sesi()->get();
        $sesi1 = $sesiList[0];
        $sesi2 = $sesiList[1];
        $qr = app(QrService::class)->payload($ep);

        // Hadir 2 sesi (100% Lulus)
        $this->actingAs($admin)->postJson(route('admin.events.absensi.process', $event), ['qr_code' => $qr, 'sesi_id' => $sesi1->id])->assertOk();
        $this->actingAs($admin)->postJson(route('admin.events.absensi.process', $event), ['qr_code' => $qr, 'sesi_id' => $sesi2->id])->assertOk();

        $absensi = Absensi::where('sesi_id', $sesi2->id)->where('anggota_id', $anggota->id)->first();
        $this->assertNotNull($absensi);

        // Batalkan sesi 2
        $res = $this->actingAs($admin)
            ->deleteJson(route('admin.events.absensi.destroy', [$event, $sesi2, $absensi]));
        $res->assertOk()
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseMissing('absensi', ['id' => $absensi->id]);

        // Kehadiran turun jadi 50% dan status kelulusan dihitung ulang jadi Tidak Lulus (<75%)
        $p = PenilaianAkhir::where('event_id', $event->id)->where('anggota_id', $anggota->id)->first();
        $this->assertSame('50.00', $p->nilai_kehadiran);
        $this->assertSame('Tidak Lulus', $p->status_kelulusan);
    }

    public function test_manual_checklist_page_and_toggle(): void
    {
        [$admin, $event, $anggota, $ep] = $this->setupEvent(2);
        $sesi = $event->sesi()->first();

        // View manual checklist page
        $res = $this->actingAs($admin)
            ->get(route('admin.events.absensi.manual-page', [$event, $sesi]));
        $res->assertOk();
        $res->assertSee($anggota->nama_lengkap);

        // Toggle attend (Centang Hadir)
        $this->actingAs($admin)
            ->post(route('admin.events.absensi.toggle', [$event, $sesi, $anggota->id]))
            ->assertRedirect();

        $this->assertDatabaseHas('absensi', [
            'event_id' => $event->id,
            'sesi_id' => $sesi->id,
            'anggota_id' => $anggota->id,
            'metode' => 'manual',
        ]);

        // Toggle cancel (Batal Hadir)
        $this->actingAs($admin)
            ->post(route('admin.events.absensi.toggle', [$event, $sesi, $anggota->id]))
            ->assertRedirect();

        $this->assertDatabaseMissing('absensi', [
            'event_id' => $event->id,
            'sesi_id' => $sesi->id,
            'anggota_id' => $anggota->id,
        ]);
    }

    public function test_manual_toggle_returns_the_updated_attendance_as_json(): void
    {
        [$admin, $event, $anggota] = $this->setupEvent();
        $sesi = $event->sesi()->first();
        $url = route('admin.events.absensi.toggle', [$event, $sesi, $anggota->id]);

        $this->actingAs($admin)->postJson($url)
            ->assertOk()
            ->assertJsonStructure(['message'])
            ->assertJsonPath('ok', true)
            ->assertJsonPath('hadir', true)
            ->assertJsonPath('total_hadir', 1)
            ->assertJsonPath('waktu_scan', fn ($waktu) => is_string($waktu));

        $this->postJson($url)
            ->assertOk()
            ->assertJsonStructure(['message'])
            ->assertJsonPath('ok', true)
            ->assertJsonPath('hadir', false)
            ->assertJsonPath('total_hadir', 0)
            ->assertJsonPath('waktu_scan', null);
    }

    public function test_presensi_session_must_belong_to_the_authorized_route_event(): void
    {
        [, $event] = $this->setupEvent();
        [, $eventLain, $anggotaLain, $epLain] = $this->setupEvent();
        $fasilitator = User::factory()->create(['role' => 'fasilitator', 'status' => 'aktif']);
        $event->fasilitator()->attach($fasilitator);
        $sesiId = $eventLain->sesi()->first()->id;

        $this->actingAs($fasilitator)->postJson(route('admin.events.absensi.process', $event), [
            'qr_code' => app(QrService::class)->payload($epLain),
            'sesi_id' => $sesiId,
        ])->assertForbidden();

        $this->postJson(route('admin.events.absensi.manual', $event), [
            'anggota_id' => $anggotaLain->id,
            'sesi_id' => $sesiId,
        ])->assertForbidden();
    }

    public function test_bulk_all_and_copy_session_attendance(): void
    {
        [$admin, $event, $anggota, $ep] = $this->setupEvent(2);
        $sesiList = $event->sesi()->orderBy('urutan')->get();
        $sesi1 = $sesiList[0];
        $sesi2 = $sesiList[1];

        // Bulk all hadir di Sesi 1
        $this->actingAs($admin)
            ->post(route('admin.events.absensi.bulk-all', [$event, $sesi1]))
            ->assertRedirect();

        $this->assertDatabaseHas('absensi', [
            'event_id' => $event->id,
            'sesi_id' => $sesi1->id,
            'anggota_id' => $anggota->id,
            'metode' => 'manual',
        ]);

        $anggotaNonaktif = Anggota::factory()->create();
        EventPeserta::create([
            'event_id' => $event->id,
            'anggota_id' => $anggotaNonaktif->id,
            'qr_token' => app(QrService::class)->generateToken(),
            'status_aktif' => false,
        ]);
        Absensi::create([
            'event_id' => $event->id,
            'sesi_id' => $sesi1->id,
            'anggota_id' => $anggotaNonaktif->id,
            'waktu_scan' => now(),
            'scanned_by' => $admin->id,
            'metode' => 'manual',
        ]);

        // Copy dari Sesi 1 ke Sesi 2
        $this->actingAs($admin)
            ->post(route('admin.events.absensi.copy', [$event, $sesi2]), [
                'source_sesi_id' => $sesi1->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('absensi', [
            'event_id' => $event->id,
            'sesi_id' => $sesi2->id,
            'anggota_id' => $anggota->id,
            'metode' => 'manual',
        ]);
        $this->assertDatabaseMissing('absensi', [
            'sesi_id' => $sesi2->id,
            'anggota_id' => $anggotaNonaktif->id,
        ]);
    }
}
