<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventPeserta;
use App\Models\Keaktifan;
use App\Services\NilaiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KeaktifanController extends Controller
{
    public function __construct(private readonly NilaiService $nilai) {}

    public function index(Event $event): View
    {
        $peserta = EventPeserta::where('event_id', $event->id)
            ->where('status_aktif', true)
            ->with('anggota')
            ->get()
            ->sortBy('anggota.nama_lengkap')
            ->values();

        $counts = Keaktifan::where('event_id', $event->id)
            ->selectRaw('anggota_id, count(*) as total')
            ->groupBy('anggota_id')
            ->pluck('total', 'anggota_id');

        $sesiList = $event->sesi()->orderBy('urutan')->get();

        $riwayatKeaktifan = Keaktifan::where('event_id', $event->id)
            ->with(['anggota', 'sesi'])
            ->latest()
            ->take(50)
            ->get();

        return view('admin.events.keaktifan', compact('event', 'peserta', 'counts', 'sesiList', 'riwayatKeaktifan'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate([
            'anggota_id' => ['required', 'integer'],
            'jenis' => ['required', 'in:tanya,jawab,kultum,imam,adzan,juara_outbound'],
            'sesi_id' => ['nullable', 'integer', Rule::exists('event_sesi', 'id')->where('event_id', $event->id)],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        $registered = EventPeserta::where('event_id', $event->id)
            ->where('anggota_id', $data['anggota_id'])
            ->where('status_aktif', true)
            ->exists();

        if (! $registered) {
            return back()->with('error', 'Peserta tidak terdaftar pada event ini.');
        }

        DB::transaction(function () use ($event, $data) {
            Keaktifan::create($data + ['event_id' => $event->id, 'dicatat_oleh' => auth()->id()]);
            $this->nilai->hitungUlangPeserta($event, $data['anggota_id']);
        }, 3);

        return back()->with('success', 'Keaktifan dicatat.');
    }

    public function destroy(Event $event, Keaktifan $keaktifan): RedirectResponse
    {
        abort_unless((int) $keaktifan->event_id === (int) $event->id, 404);

        DB::transaction(function () use ($event, $keaktifan) {
            Keaktifan::whereKey($keaktifan->id)->delete();
            $this->nilai->hitungUlangPeserta($event, $keaktifan->anggota_id);
        }, 3);

        return back()->with('success', 'Keaktifan dihapus.');
    }
}
