<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Event;
use App\Models\EventSesi;
use App\Services\AbsensiService;
use App\Services\NilaiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    public function __construct(private readonly AbsensiService $absensi) {}

    public function scanPage(Event $event, EventSesi $sesi): View
    {
        if ((int) $sesi->event_id !== (int) $event->id) {
            abort(403);
        }

        $totalPeserta = $event->pesertaAktif()->count();
        $totalHadir = Absensi::where('sesi_id', $sesi->id)->count();

        return view('admin.absensi.scan', compact('event', 'sesi', 'totalPeserta', 'totalHadir'));
    }

    public function manualPage(Event $event, EventSesi $sesi): View
    {
        if ((int) $sesi->event_id !== (int) $event->id) {
            abort(403);
        }

        $peserta = $event->pesertaAktif()
            ->with(['anggota.user'])
            ->get()
            ->sortBy('anggota.nama_lengkap')
            ->values();

        $absensiMap = Absensi::where('sesi_id', $sesi->id)
            ->get()
            ->keyBy('anggota_id');

        $previousSessions = EventSesi::where('event_id', $event->id)
            ->where('id', '!=', $sesi->id)
            ->where('urutan', '<', $sesi->urutan)
            ->orderByDesc('urutan')
            ->get();

        $totalPeserta = $peserta->count();
        $totalHadir = $absensiMap->count();

        return view('admin.absensi.manual', compact(
            'event',
            'sesi',
            'peserta',
            'absensiMap',
            'previousSessions',
            'totalPeserta',
            'totalHadir'
        ));
    }

    public function toggle(Request $request, Event $event, EventSesi $sesi, int $anggotaId): JsonResponse|RedirectResponse
    {
        if ((int) $sesi->event_id !== (int) $event->id) {
            abort(403);
        }

        $existing = Absensi::where('sesi_id', $sesi->id)
            ->where('anggota_id', $anggotaId)
            ->first();

        if ($existing) {
            $existing->delete();
            $this->absensi->recalculateAttendance($event->id, $anggotaId);
            app(NilaiService::class)->hitungUlangPeserta($event, $anggotaId);

            return $this->toggleResponse($request, $sesi, null, 'Presensi peserta berhasil dibatalkan.');
        }

        $result = $this->absensi->manual((int) $sesi->id, $anggotaId, auth()->id());
        if ($result['status'] === 'error') {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $result['message']], 422);
            }

            return back()->with('error', $result['message']);
        }

        app(NilaiService::class)->hitungUlangPeserta($event, $anggotaId);

        return $this->toggleResponse($request, $sesi, $result['waktu_scan'], "Peserta {$result['nama']} berhasil dicatat hadir.");
    }

    private function toggleResponse(Request $request, EventSesi $sesi, ?string $waktuScan, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'hadir' => $waktuScan !== null,
                'waktu_scan' => $waktuScan,
                'message' => $message,
                'total_hadir' => Absensi::where('sesi_id', $sesi->id)->count(),
            ]);
        }

        return back()->with('success', $message);
    }

    public function bulkAll(Request $request, Event $event, EventSesi $sesi): RedirectResponse
    {
        if ((int) $sesi->event_id !== (int) $event->id) {
            abort(403);
        }

        $added = $this->simpanKehadiranMassal($event, $sesi, $event->pesertaAktif()->pluck('anggota_id'));

        return back()->with('success', "Berhasil menandai {$added} peserta hadir pada sesi ini.");
    }

    public function copyFromSession(Request $request, Event $event, EventSesi $sesi): RedirectResponse
    {
        if ((int) $sesi->event_id !== (int) $event->id) {
            abort(403);
        }

        $data = $request->validate([
            'source_sesi_id' => ['required', 'integer', 'exists:event_sesi,id'],
        ]);

        $sourceSesi = EventSesi::where('event_id', $event->id)->findOrFail($data['source_sesi_id']);
        $sourceHadir = Absensi::where('sesi_id', $sourceSesi->id)->pluck('anggota_id');
        $pesertaAktif = $event->pesertaAktif()->pluck('anggota_id');
        $copied = $this->simpanKehadiranMassal($event, $sesi, $pesertaAktif->intersect($sourceHadir));

        return back()->with('success', "Berhasil menyalin presensi {$copied} peserta dari {$sourceSesi->nama_sesi}.");
    }

    private function simpanKehadiranMassal(Event $event, EventSesi $sesi, Collection $anggotaIds): int
    {
        return DB::transaction(function () use ($event, $sesi, $anggotaIds) {
            $sudahHadir = Absensi::where('sesi_id', $sesi->id)->pluck('anggota_id');
            $now = now();
            $authId = auth()->id();
            $jumlah = 0;

            foreach ($anggotaIds->diff($sudahHadir)->sort() as $anggotaId) {
                try {
                    Absensi::create([
                        'event_id' => $event->id,
                        'sesi_id' => $sesi->id,
                        'anggota_id' => $anggotaId,
                        'waktu_scan' => $now,
                        'scanned_by' => $authId,
                        'metode' => 'manual',
                    ]);
                    $jumlah++;
                } catch (UniqueConstraintViolationException) {
                    // Permintaan presensi lain sudah mencatat peserta pada sesi ini.
                }
            }

            if ($jumlah > 0) {
                app(NilaiService::class)->hitungUlang($event);
            }

            return $jumlah;
        }, 3);
    }

    public function process(Request $request, Event $event): JsonResponse
    {
        $data = $request->validate([
            'qr_code' => ['required', 'string', 'max:500'],
            'sesi_id' => ['required', 'integer'],
        ]);

        $sesi = EventSesi::findOrFail($data['sesi_id']);
        abort_unless((int) $sesi->event_id === (int) $event->id, 403);

        $result = $this->absensi->scan($data['qr_code'], $sesi->id, auth()->id());

        return response()->json($result, $result['status'] === 'error' ? 422 : 200);
    }

    public function manual(Request $request, Event $event): JsonResponse
    {
        $data = $request->validate([
            'anggota_id' => ['required', 'integer'],
            'sesi_id' => ['required', 'integer'],
        ]);

        $sesi = EventSesi::findOrFail($data['sesi_id']);
        abort_unless((int) $sesi->event_id === (int) $event->id, 403);

        $result = $this->absensi->manual(
            $sesi->id,
            (int) $data['anggota_id'],
            auth()->id()
        );

        return response()->json($result, $result['status'] === 'error' ? 422 : 200);
    }

    public function recent(Event $event, EventSesi $sesi): JsonResponse
    {
        if ((int) $sesi->event_id !== (int) $event->id) {
            abort(403);
        }

        $records = Absensi::where('sesi_id', $sesi->id)
            ->with('anggota:id,nama_lengkap,updated_at')
            ->latest('waktu_scan')
            ->limit(50)
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'nama' => $a->anggota->nama_lengkap,
                'foto' => $a->anggota->fotoPresensiUrl(),
                'waktu' => $a->waktu_scan->format('H:i'),
                'metode' => $a->metode,
            ]);

        $total = Absensi::where('sesi_id', $sesi->id)->count();

        return response()->json([
            'records' => $records,
            'total' => $total,
        ]);
    }

    public function cetakLembar(Event $event, EventSesi $sesi)
    {
        if ((int) $sesi->event_id !== (int) $event->id) {
            abort(403);
        }

        $peserta = $event->pesertaAktif()
            ->with('anggota')
            ->get()
            ->sortBy('anggota.nama_lengkap')
            ->values();

        $pdf = Pdf::loadView('pdf.lembar-presensi', compact('event', 'sesi', 'peserta'))
            ->setPaper('a4', 'portrait');

        $slug = Str::slug($event->nama_event);

        return $pdf->download("lembar-presensi-{$slug}-sesi-{$sesi->urutan}.pdf");
    }

    public function destroy(Event $event, EventSesi $sesi, Absensi $absensi): JsonResponse
    {
        if ((int) $sesi->event_id !== (int) $event->id || (int) $absensi->sesi_id !== (int) $sesi->id) {
            abort(403);
        }

        $anggotaId = (int) $absensi->anggota_id;
        $absensi->delete();

        $this->absensi->recalculateAttendance($event->id, $anggotaId);
        app(NilaiService::class)->hitungUlangPeserta($event, $anggotaId);

        return response()->json([
            'status' => 'success',
            'message' => 'Presensi berhasil dibatalkan.',
        ]);
    }
}
