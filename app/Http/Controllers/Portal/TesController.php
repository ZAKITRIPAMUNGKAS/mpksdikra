<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventPeserta;
use App\Models\JawabanPeserta;
use App\Models\PenilaianAkhir;
use App\Models\PesertaTesMulai;
use App\Models\SesiTes;
use App\Models\Soal;
use App\Services\TesService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TesController extends Controller
{
    public function __construct(private readonly TesService $tes) {}

    public function index(): View
    {
        $anggota = auth()->user()->anggota;
        $events = EventPeserta::where('anggota_id', $anggota->id)
            ->where('status_aktif', true)
            ->with('event')
            ->latest()
            ->get();

        $eventIds = $events->pluck('event_id');
        $sesiMap = SesiTes::whereIn('event_id', $eventIds)
            ->get()
            ->groupBy('event_id')
            ->map(fn ($items) => $items->keyBy('tipe'));

        $mulaiMap = PesertaTesMulai::whereIn('event_id', $eventIds)
            ->where('anggota_id', $anggota->id)
            ->get()
            ->groupBy('event_id')
            ->map(fn ($items) => $items->keyBy('tipe'));

        $nilaiMap = PenilaianAkhir::whereIn('event_id', $eventIds)
            ->where('anggota_id', $anggota->id)
            ->get()
            ->keyBy('event_id');

        foreach ($events as $ep) {
            $sesiEvent = $sesiMap->get($ep->event_id, collect());
            $mulaiEvent = $mulaiMap->get($ep->event_id, collect());
            $nilai = $nilaiMap->get($ep->event_id);

            $ep->tes_status = [
                'pretest' => [
                    'aktif' => ($sesiEvent->get('pretest')?->status === 'aktif'),
                    'selesai' => $mulaiEvent->get('pretest')?->waktu_selesai !== null,
                    'nilai' => $nilai?->nilai_pretest,
                ],
                'posttest' => [
                    'aktif' => ($sesiEvent->get('posttest')?->status === 'aktif'),
                    'selesai' => $mulaiEvent->get('posttest')?->waktu_selesai !== null,
                    'nilai' => $nilai?->nilai_posttest,
                ],
            ];
        }

        return view('portal.tes.index', compact('events'));
    }

    public function show(Request $request, Event $event, string $tipe): View|RedirectResponse
    {
        $this->authorize('participate', $event);
        abort_unless(in_array($tipe, ['pretest', 'posttest'], true), 404);

        $sesi = SesiTes::where('event_id', $event->id)->where('tipe', $tipe)->first();
        $anggota = auth()->user()->anggota;

        if (! $sesi || $sesi->status !== 'aktif') {
            return view('portal.tes.closed', compact('event', 'tipe'));
        }

        $wajibGps = $tipe === 'posttest' && $event->posttest_gps_wajib;
        if ($wajibGps) {
            $izin = $request->session()->pull('gps_posttest.'.$event->id, []);
            if (($izin['konfigurasi'] ?? null) !== $this->konfigurasiLokasi($event) || ($izin['berlaku_sampai'] ?? 0) < now()->timestamp) {
                return view('portal.tes.lokasi', compact('event', 'tipe'));
            }
        }

        $mulai = $this->tes->startAttempt($event, $anggota->id, $tipe);
        if ($mulai->waktu_selesai !== null) {
            return redirect()->route('portal.tes.index');
        }

        $remaining = $this->tes->remainingSeconds($mulai, $sesi);
        if ($remaining <= 0) {
            $score = $this->tes->submitAnswers($event, $mulai, [], recoverExpired: true);

            return $this->submissionResponse($score);
        }

        $questions = Soal::where('event_id', $event->id)->where('tipe', $tipe)->with('pilihan')->orderBy('urutan')->get();
        $savedAnswers = JawabanPeserta::where('event_id', $event->id)
            ->where('anggota_id', $anggota->id)
            ->whereIn('soal_id', $questions->modelKeys())
            ->whereNotNull('pilihan_id')
            ->pluck('pilihan_id', 'soal_id')
            ->all();

        return view('portal.tes.take', compact('event', 'tipe', 'questions', 'remaining', 'mulai', 'savedAnswers', 'wajibGps'));
    }

    public function verifikasiLokasi(Request $request, Event $event, string $tipe): RedirectResponse
    {
        $this->authorize('participate', $event);
        abort_unless($tipe === 'posttest' && $event->posttest_gps_wajib, 404);
        abort_unless($event->sesiTes()->where('tipe', $tipe)->where('status', 'aktif')->exists(), 403, 'Posttest belum dibuka.');

        $request->session()->forget('gps_posttest.'.$event->id);
        $this->periksaLokasi($request, $event);
        $request->session()->put('gps_posttest.'.$event->id, [
            'konfigurasi' => $this->konfigurasiLokasi($event),
            'berlaku_sampai' => now()->addMinutes(2)->timestamp,
        ]);

        return to_route('portal.tes.show', [$event, $tipe]);
    }

    public function autosave(Request $request, Event $event, string $tipe): Response
    {
        $this->authorize('participate', $event);
        abort_unless(in_array($tipe, ['pretest', 'posttest'], true), 404);

        if ($tipe === 'posttest' && $event->posttest_gps_wajib) {
            $this->periksaLokasi($request, $event);
        }

        $data = $request->validate([
            'soal_id' => ['required', 'integer'],
            'pilihan_id' => ['required', 'integer'],
        ]);
        $mulai = PesertaTesMulai::where('event_id', $event->id)
            ->where('anggota_id', auth()->user()->anggota->id)
            ->where('tipe', $tipe)
            ->first();
        abort_unless($mulai, 403, 'Tes belum dimulai.');

        $this->tes->saveDraft($mulai, $data);

        return response()->noContent();
    }

    public function submit(Request $request, Event $event, string $tipe): RedirectResponse
    {
        $this->authorize('participate', $event);
        abort_unless(in_array($tipe, ['pretest', 'posttest'], true), 404);

        $sesi = SesiTes::where('event_id', $event->id)->where('tipe', $tipe)->first();
        abort_unless($sesi && $sesi->status === 'aktif', 403, 'Sesi tes tidak aktif.');

        $wajibGps = $tipe === 'posttest' && $event->posttest_gps_wajib;
        if ($wajibGps) {
            $this->periksaLokasi($request, $event);
        }

        $data = $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*' => ['array:soal_id,pilihan_id'],
            'answers.*.soal_id' => ['required', 'integer'],
            'answers.*.pilihan_id' => ['nullable', 'integer'],
            'auto_submitted' => ['nullable', 'boolean'],
            'timed_out' => ['nullable', 'boolean'],
        ]);
        $autoViolation = $request->boolean('auto_submitted');
        $anggotaId = auth()->user()->anggota->id;
        $mulai = $wajibGps
            ? PesertaTesMulai::where('event_id', $event->id)->where('anggota_id', $anggotaId)->where('tipe', $tipe)->first()
            : $this->tes->startAttempt($event, $anggotaId, $tipe);
        abort_unless($mulai, 403, 'Posttest belum dimulai.');
        $score = $this->tes->submitAnswers($event, $mulai, $data['answers'] ?? [], $autoViolation || $request->boolean('timed_out'));

        return $this->submissionResponse($score, $autoViolation);
    }

    private function konfigurasiLokasi(Event $event): string
    {
        return implode(':', [auth()->id(), $event->posttest_lintang, $event->posttest_bujur, $event->posttest_radius_meter]);
    }

    private function periksaLokasi(Request $request, Event $event): void
    {
        abort_if($event->posttest_lintang === null || $event->posttest_bujur === null || $event->posttest_radius_meter < 25, 403, 'Panitia belum melengkapi lokasi posttest.');

        $validator = Validator::make($request->only('lintang', 'bujur', 'akurasi'), [
            'lintang' => ['required', 'numeric', 'between:-90,90'],
            'bujur' => ['required', 'numeric', 'between:-180,180'],
            'akurasi' => ['required', 'numeric', 'gt:0'],
        ]);
        if ($validator->fails()) {
            $this->tolakLokasi($request, 'Aktifkan GPS dan beri izin lokasi kepada browser.');
        }
        $lokasi = $validator->validated();

        if ((float) $lokasi['akurasi'] > min($event->posttest_radius_meter, 100)) {
            $this->tolakLokasi($request, 'Lokasi belum cukup akurat. Dekati area yang terbuka dan coba lagi.');
        }

        $lintangPeserta = deg2rad((float) $lokasi['lintang']);
        $lintangKegiatan = deg2rad($event->posttest_lintang);
        $bedaBujur = deg2rad((float) $lokasi['bujur'] - $event->posttest_bujur);
        $busur = sin(($lintangPeserta - $lintangKegiatan) / 2) ** 2
            + cos($lintangPeserta) * cos($lintangKegiatan) * sin($bedaBujur / 2) ** 2;
        $jarakMeter = 12_742_000 * asin(sqrt(min(1, $busur)));

        if ($jarakMeter > $event->posttest_radius_meter) {
            $this->tolakLokasi($request, 'Lokasi Anda berada di luar area posttest. Kembali ke lokasi kegiatan lalu coba lagi.');
        }
    }

    private function tolakLokasi(Request $request, string $pesan): never
    {
        if ($request->expectsJson()) {
            throw ValidationException::withMessages(['lokasi' => $pesan]);
        }

        throw new HttpResponseException(back()->withErrors(['lokasi' => $pesan]));
    }

    private function submissionResponse(?float $score, bool $autoViolation = false): RedirectResponse
    {
        if ($score === null) {
            return redirect()->route('portal.tes.index')->with('warning', 'Tes ini sudah diserahkan sebelumnya.');
        }

        if ($autoViolation) {
            return redirect()->route('portal.tes.index')
                ->with('warning', "Ujian otomatis dikumpulkan karena terdeteksi 2 kali pelanggaran (pindah halaman/tab atau menyalin soal). Nilai: {$score}");
        }

        return redirect()->route('portal.tes.index')->with('success', "Tes selesai. Nilai: {$score}");
    }
}
