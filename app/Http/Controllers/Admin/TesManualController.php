<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventPeserta;
use App\Models\JawabanPeserta;
use App\Models\PenilaianAkhir;
use App\Models\PesertaTesMulai;
use App\Models\SesiTes;
use App\Services\NilaiService;
use App\Services\TesService;
use App\Support\LembarJawabanGrafik;
use App\Support\LembarJawabanLayout;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class TesManualController extends Controller
{
    public function __construct(
        private readonly TesService $tes,
        private readonly NilaiService $nilai
    ) {}

    public function index(Request $request, Event $event, string $tipe): View|JsonResponse
    {
        abort_unless(in_array($tipe, ['pretest', 'posttest'], true), 404);

        $soal = $this->tes->soalBerurutan($event, $tipe);
        $kunci = $this->tes->kunciJawaban($soal);

        $peserta = $event->pesertaAktif()
            ->whereHas('anggota')
            ->with('anggota')
            ->get()
            ->sortBy('anggota.nama_lengkap')
            ->values();

        $status = PesertaTesMulai::where('event_id', $event->id)
            ->where('tipe', $tipe)
            ->orderBy('anggota_id')
            ->get()
            ->keyBy('anggota_id');

        $kolom = $tipe === 'pretest' ? 'nilai_pretest' : 'nilai_posttest';
        $nilai = PenilaianAkhir::where('event_id', $event->id)->orderBy('anggota_id')->pluck($kolom, 'anggota_id');

        $tersimpan = $this->jawabanManualTersimpan($event, $soal, $status);
        $versi = hash('sha256', json_encode([$soal->modelKeys(), $peserta->modelKeys(), $status, $nilai, $tersimpan], JSON_THROW_ON_ERROR));
        if ($request->expectsJson()) {
            return response()->json(['versi' => $versi])->header('Cache-Control', 'private, no-store');
        }

        $layout = null;
        $layoutError = null;
        if ($soal->isNotEmpty()) {
            try {
                $layout = LembarJawabanLayout::build($soal->count(), $this->labelPilihan($soal));
            } catch (InvalidArgumentException $e) {
                $layoutError = $e->getMessage();
            }
        }

        $baris = $peserta->mapWithKeys(function ($ep) use ($status, $nilai) {
            $st = $status->get($ep->anggota_id);
            $kode = match (true) {
                ! $st => 'belum',
                $st->sumber === 'manual' => 'manual',
                (bool) $st->waktu_selesai => 'online',
                default => 'sedang',
            };

            return [$ep->anggota_id => [
                'status' => $kode,
                'waktu' => $st?->updated_at,
                'nilai' => number_format((float) ($nilai[$ep->anggota_id] ?? 0), 1),
            ]];
        })->all();

        $label = $tipe === 'pretest' ? 'Pretest' : 'Posttest';
        $cfg = [
            'judul' => 'Input Jawaban Kertas — '.$label,
            'pengantar' => 'Untuk peserta yang mengerjakan '.strtolower($label).' di lembar kertas. Ketik jawaban berurutan, satu huruf per soal. Nilai dihitung otomatis dengan rumus yang sama seperti tes online.',
            'contoh' => 'ACBDA BCDAB',
            'satuan' => 'soal',
            'jumlah' => $soal->count(),
            'kunci' => $kunci,
            'skala' => [],
            'labels' => $soal->isNotEmpty() ? $this->labelPilihan($soal) : ['A', 'B', 'C', 'D'],
            'kodeLembar' => $tipe,
            'tabs' => collect(['pretest' => 'Pretest', 'posttest' => 'Posttest'])
                ->map(fn ($l, $t) => ['label' => $l, 'url' => route('admin.events.tes-manual.index', [$event, $t]), 'aktif' => $t === $tipe])
                ->values()->all(),
            'kosong' => ['pesan' => 'Bank soal '.strtolower($label).' masih kosong.', 'url' => route('admin.events.soal.index', [$event, $tipe]), 'link' => 'Tambahkan soal'],
            'cetak' => [
                ['label' => 'Cetak Lembar Soal', 'url' => route('admin.events.tes-manual.cetak', [$event, $tipe, 'soal']), 'tabBaru' => true, 'pilihPeserta' => false],
                ['label' => 'Cetak Lembar Jawaban', 'url' => route('admin.events.tes-manual.cetak', [$event, $tipe, 'jawaban']), 'tabBaru' => false, 'pilihPeserta' => true],
            ],
            'storeUrl' => route('admin.events.tes-manual.store', [$event, $tipe]),
            'versiSinkronisasi' => $versi,
            'destroyUrl' => route('admin.events.tes-manual.destroy', [$event, $tipe, '__ID__']),
            'ulangUrl' => route('admin.events.tes-manual.ulang', [$event, $tipe, '__ID__']),
            'ulangLabel' => 'Ulang Tes',
            'ulangKonfirmasi' => 'Ulang '.strtolower($label).' untuk :nama? Jawaban dan nilai '.strtolower($label).'-nya dihapus, lalu peserta bisa mengerjakan lagi saat sesi tes dibuka.',
            'hapusKonfirmasi' => 'Hapus input kertas '.strtolower($label).' untuk :nama? Nilainya kembali 0 dan peserta bisa mengerjakan lagi.',
            'onlinePesan' => 'Sudah mengerjakan online. Klik Ulang Tes bila peserta perlu mengerjakan ulang.',
            'semuaOnlinePesan' => 'Semua peserta sudah mengerjakan online.',
            'simpanLabel' => 'Simpan & Hitung Nilai',
        ];

        return view('admin.events.input-kertas', compact('event', 'cfg', 'peserta', 'baris', 'tersimpan', 'layout', 'layoutError'));
    }

    public function store(Request $request, Event $event, string $tipe): RedirectResponse
    {
        abort_unless(in_array($tipe, ['pretest', 'posttest'], true), 404);

        $data = $request->validate([
            'jawaban' => ['required', 'array'],
            'jawaban.*' => ['nullable', 'string', 'max:500'],
            'awal' => ['sometimes', 'array'],
            'awal.*' => ['nullable', 'string', 'max:500'],
        ]);

        $soal = $this->tes->soalBerurutan($event, $tipe);
        if ($soal->isEmpty()) {
            return back()->with('error', 'Bank soal '.$tipe.' masih kosong. Tambahkan soal terlebih dahulu.');
        }

        $pesertaIds = $event->pesertaAktif()->pluck('anggota_id')->flip();
        $status = PesertaTesMulai::where('event_id', $event->id)->where('tipe', $tipe)->get()->keyBy('anggota_id');
        $tersimpan = $this->jawabanManualTersimpan($event, $soal, $status);

        $antrian = [];
        $dasar = [];
        $errors = [];
        foreach ($data['jawaban'] as $anggotaId => $jawaban) {
            $anggotaId = (int) $anggotaId;
            $jawaban = $this->tes->normalisasiJawaban($jawaban);
            $dilihat = $this->tes->normalisasiJawaban($data['awal'][$anggotaId] ?? '');

            if ($jawaban === '' || ($tersimpan[$anggotaId] ?? null) === $jawaban || (isset($data['awal']) && $dilihat === $jawaban)) {
                continue;
            }

            if (! $pesertaIds->has($anggotaId)) {
                $errors["jawaban.$anggotaId"] = 'Bukan peserta aktif kegiatan ini.';

                continue;
            }

            if ($this->tes->sudahOnline($event, $anggotaId, $tipe)) {
                $errors["jawaban.$anggotaId"] = 'Peserta sudah mengerjakan online; nilai online tidak ditimpa.';

                continue;
            }

            try {
                $this->tes->petakanJawabanManual($soal, $jawaban);
                $antrian[$anggotaId] = $jawaban;
                $dasar[$anggotaId] = isset($data['awal']) ? $dilihat : ($tersimpan[$anggotaId] ?? '');
            } catch (InvalidArgumentException $e) {
                $errors["jawaban.$anggotaId"] = $e->getMessage();
            }
        }

        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        if (! $antrian) {
            return back()->with('warning', 'Tidak ada jawaban baru atau perubahan yang disimpan.');
        }

        $jumlah = DB::transaction(function () use ($event, $tipe, $soal, $antrian, $dasar) {
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $statusTerbaru = PesertaTesMulai::where('event_id', $event->id)->where('tipe', $tipe)
                ->whereIn('anggota_id', array_keys($antrian))->get()->keyBy('anggota_id');
            $jawabanTerbaru = $this->jawabanManualTersimpan($event, $soal, $statusTerbaru);
            $jumlah = 0;
            foreach ($antrian as $anggotaId => $jawaban) {
                $sekarang = $jawabanTerbaru[$anggotaId] ?? '';
                if ($sekarang === $jawaban) {
                    continue;
                }
                if ($sekarang !== $dasar[$anggotaId]) {
                    throw ValidationException::withMessages(["jawaban.$anggotaId" => 'Jawaban berubah sejak halaman dibuka. Bandingkan draf dengan jawaban tersimpan sebelum menyimpan ulang.']);
                }
                try {
                    $this->tes->simpanJawabanManual($event, $anggotaId, $tipe, $jawaban, (int) auth()->id());
                    $jumlah++;
                } catch (InvalidArgumentException $e) {
                    throw ValidationException::withMessages(["jawaban.$anggotaId" => $e->getMessage()]);
                }
            }
            if ($jumlah > 0) {
                $this->nilai->hitungUlang($event);
            }

            return $jumlah;
        }, 3);

        return $jumlah > 0
            ? back()->with('success', $jumlah.' lembar jawaban '.$tipe.' tersimpan dan dinilai.')
            : back()->with('warning', 'Jawaban tersebut sudah tersimpan.');
    }

    public function destroy(Event $event, string $tipe, int $anggota): RedirectResponse
    {
        abort_unless(in_array($tipe, ['pretest', 'posttest'], true), 404);

        $dihapus = DB::transaction(function () use ($event, $tipe, $anggota) {
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $ok = $this->tes->hapusJawabanManual($event, $anggota, $tipe, (int) auth()->id());
            if ($ok) {
                $this->nilai->hitungUlang($event);
            }

            return $ok;
        });

        return $dihapus
            ? back()->with('success', 'Input kertas '.$tipe.' dihapus. Peserta kembali berstatus belum mengerjakan.')
            : back()->with('error', 'Tidak ada input kertas untuk dihapus. Nilai online tidak bisa dihapus dari sini.');
    }

    /**
     * Ulang tes peserta yang sudah selesai (online maupun kertas): jawaban & nilai dihapus,
     * peserta dapat mengerjakan kembali selama sesi tes dibuka.
     */
    public function ulang(Event $event, string $tipe, int $anggota): RedirectResponse
    {
        abort_unless(in_array($tipe, ['pretest', 'posttest'], true), 404);

        $terdaftar = $event->peserta()->where('anggota_id', $anggota)->exists();
        abort_unless($terdaftar, 404);

        if (! $this->tes->hasSubmitted($event, $anggota, $tipe)) {
            return back()->with('error', 'Peserta belum menyelesaikan '.$tipe.', jadi belum ada yang perlu diulang.');
        }

        DB::transaction(function () use ($event, $tipe, $anggota) {
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $this->tes->ulangTes($event, $anggota, $tipe, (int) auth()->id());
            $this->nilai->hitungUlang($event);
        });

        $label = $tipe === 'pretest' ? 'Pretest' : 'Posttest';
        $sesiAktif = SesiTes::where('event_id', $event->id)->where('tipe', $tipe)->where('status', 'aktif')->exists();

        return back()->with('success', $label.' peserta direset. Peserta bisa mengerjakan ulang'
            .($sesiAktif ? ' sekarang.' : ' setelah sesi '.strtolower($label).' dibuka.'));
    }

    public function cetak(Request $request, Event $event, string $tipe, string $lembar): Response
    {
        abort_unless(in_array($tipe, ['pretest', 'posttest'], true), 404);

        $soal = $this->tes->soalBerurutan($event, $tipe);
        abort_if($soal->isEmpty(), 404, 'Bank soal masih kosong.');
        $label = $tipe === 'pretest' ? 'Pretest' : 'Posttest';

        // Lembar soal dicetak lewat browser: DomPDF tidak bisa menyambung huruf Arab / RTL.
        if ($lembar === 'soal') {
            $durasi = SesiTes::where('event_id', $event->id)->where('tipe', $tipe)->value('durasi_menit');

            return response()->view('admin.events.tes-manual-soal', compact('event', 'tipe', 'label', 'soal', 'durasi'));
        }

        $semuaPeserta = $event->pesertaAktif()->whereHas('anggota')->with('anggota')->get()->sortBy('anggota.nama_lengkap')->values();
        $semuaPeserta->each(fn ($ep, $i) => $ep->setAttribute('no_urut', $i + 1));
        $selectedIds = EventPeserta::selectedIdsFromRequest($request);
        $peserta = $selectedIds !== []
            ? $semuaPeserta->whereIn('id', $selectedIds)->values()
            : $semuaPeserta;
        abort_if($selectedIds !== [] && $peserta->isEmpty(), 404, 'Tidak ada peserta terpilih untuk dicetak.');

        try {
            $layout = LembarJawabanLayout::build($soal->count(), $this->labelPilihan($soal));
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }
        @ini_set('memory_limit', '512M');
        $latar = LembarJawabanGrafik::latarDataUri($layout);

        $pdf = Pdf::loadView('admin.events.tes-manual-cetak', compact('event', 'tipe', 'label', 'soal', 'peserta', 'layout', 'latar'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('lembar-jawaban-'.$tipe.'-'.str($event->nama_event)->slug().'.pdf');
    }

    /**
     * @return array<int, string>
     */
    private function labelPilihan($soal): array
    {
        $labels = $soal->flatMap(fn ($s) => $s->pilihan->pluck('label'))
            ->map(fn ($l) => strtoupper($l))
            ->unique()
            ->sort()
            ->values()
            ->all();

        return $labels ?: ['A', 'B', 'C', 'D'];
    }

    /**
     * Rekonstruksi string jawaban untuk peserta yang nilainya diinput manual.
     *
     * @return array<int, string> anggota_id => "ACB-D..."
     */
    private function jawabanManualTersimpan(Event $event, $soal, $status): array
    {
        $manualIds = $status->where('sumber', 'manual')->keys()->all();
        if (! $manualIds || $soal->isEmpty()) {
            return [];
        }

        $urutan = $soal->pluck('id')->flip();
        $hasil = [];

        JawabanPeserta::where('event_id', $event->id)
            ->whereIn('anggota_id', $manualIds)
            ->whereIn('soal_id', $soal->pluck('id'))
            ->with('pilihan')
            ->get()
            ->groupBy('anggota_id')
            ->each(function ($rows, $anggotaId) use ($urutan, $soal, &$hasil) {
                $huruf = array_fill(0, $soal->count(), '-');
                foreach ($rows as $row) {
                    if ($row->pilihan) {
                        $huruf[$urutan[$row->soal_id]] = strtoupper($row->pilihan->label);
                    }
                }
                $hasil[(int) $anggotaId] = implode('', $huruf);
            });

        return $hasil;
    }
}
