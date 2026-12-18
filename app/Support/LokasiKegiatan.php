<?php

namespace App\Support;

use App\Models\Event;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class LokasiKegiatan
{
    public static function izinkan(Request $request, Event $event, string $isian): void
    {
        $kunci = "gps_tes.{$event->id}.$isian";
        $request->session()->forget($kunci);
        self::periksa($request, $event);
        $request->session()->put($kunci, [
            'konfigurasi' => self::konfigurasi($request, $event),
            'berlaku_sampai' => now()->addMinutes(2)->timestamp,
        ]);
    }

    public static function pakaiIzin(Request $request, Event $event, string $isian): bool
    {
        $izin = $request->session()->pull("gps_tes.{$event->id}.$isian", []);

        return ($izin['konfigurasi'] ?? null) === self::konfigurasi($request, $event)
            && ($izin['berlaku_sampai'] ?? 0) >= now()->timestamp;
    }

    private static function konfigurasi(Request $request, Event $event): string
    {
        return implode(':', [$request->user()->id, $event->posttest_lintang, $event->posttest_bujur, $event->posttest_radius_meter]);
    }

    public static function periksa(Request $request, Event $event): void
    {
        abort_if($event->posttest_lintang === null || $event->posttest_bujur === null || $event->posttest_radius_meter < 25, 403, 'Panitia belum melengkapi koordinat lokasi kegiatan.');

        $validator = Validator::make($request->only('lintang', 'bujur', 'akurasi'), [
            'lintang' => ['required', 'numeric', 'between:-90,90'],
            'bujur' => ['required', 'numeric', 'between:-180,180'],
            'akurasi' => ['required', 'numeric', 'gt:0'],
        ]);
        if ($validator->fails()) {
            self::tolak($request, 'Aktifkan GPS dan beri izin lokasi kepada browser.');
        }
        $lokasi = $validator->validated();

        if ((float) $lokasi['akurasi'] > min($event->posttest_radius_meter, 100)) {
            self::tolak($request, 'Lokasi belum cukup akurat. Dekati area yang terbuka dan coba lagi.');
        }

        $lintangPeserta = deg2rad((float) $lokasi['lintang']);
        $lintangKegiatan = deg2rad($event->posttest_lintang);
        $bedaBujur = deg2rad((float) $lokasi['bujur'] - $event->posttest_bujur);
        $busur = sin(($lintangPeserta - $lintangKegiatan) / 2) ** 2
            + cos($lintangPeserta) * cos($lintangKegiatan) * sin($bedaBujur / 2) ** 2;
        $jarakMeter = 12_742_000 * asin(sqrt(min(1, $busur)));

        if ($jarakMeter > $event->posttest_radius_meter) {
            self::tolak($request, 'Lokasi Anda berada di luar radius kegiatan. Kembali ke lokasi kegiatan lalu coba lagi.');
        }
    }

    private static function tolak(Request $request, string $pesan): never
    {
        if ($request->expectsJson()) {
            throw ValidationException::withMessages(['lokasi' => $pesan]);
        }

        throw new HttpResponseException(back()->withErrors(['lokasi' => $pesan]));
    }
}
