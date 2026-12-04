<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\NilaiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AksesIsianController extends Controller
{
    private const LABEL = [
        'afektif' => 'Kuesioner Afektif',
        'angket' => 'Angket Evaluasi',
    ];

    public function update(Request $request, Event $event, string $jenis): RedirectResponse
    {
        abort_unless(in_array($jenis, Event::ISIAN_BUKA_TUTUP, true), 404);

        $data = $request->validate(['status' => ['required', 'in:aktif,tutup,nonaktif']]);

        DB::transaction(function () use ($event, $jenis, $data) {
            $terkunci = Event::lockForUpdate()->findOrFail($event->id);
            $sebelumnyaDiadakan = $terkunci->isianDiadakan($jenis);
            $terkunci->update([$jenis.'_status' => $data['status']]);

            if ($jenis === 'afektif' && $sebelumnyaDiadakan !== $terkunci->isianDiadakan($jenis)) {
                app(NilaiService::class)->hitungUlang($terkunci);
            }
        }, 3);

        $label = self::LABEL[$jenis];

        $tab = $jenis === 'afektif' ? ['tab' => 'cbt', 'sub' => 'afektif'] : ['tab' => 'feedback'];

        $pesan = match ($data['status']) {
            'aktif' => $label.' dibuka. Peserta sekarang bisa mengisi dari portal.',
            'tutup' => $label.' ditutup. Peserta tidak bisa mengisi sampai dibuka kembali.',
            'nonaktif' => $label.' tidak diadakan pada kegiatan ini.',
        };

        return redirect()->route('admin.events.show', [$event, ...$tab])->with('success', $pesan);
    }
}
