@props(['event', 'jenis', 'label'])

@php
    $statusSaatIni = $event->{$jenis.'_status'} ?? 'tutup';
    if (! in_array($statusSaatIni, ['aktif', 'tutup', 'nonaktif'], true)) {
        $statusSaatIni = $event->isianDibuka($jenis) ? 'aktif' : 'tutup';
    }
    $opsi = [
        'aktif' => [
            'teks' => 'Dibuka',
            'tombol' => 'Buka Pengisian',
            'konfirmasi' => 'Buka pengisian '.$label.' untuk peserta?',
            'aktifCls' => 'bg-emerald-600 text-white border-emerald-600',
        ],
        'tutup' => [
            'teks' => 'Ditutup',
            'tombol' => 'Tutup Pengisian',
            'konfirmasi' => 'Tutup pengisian '.$label.'? Peserta tidak bisa mengisi sampai dibuka kembali.',
            'aktifCls' => 'bg-slate-700 text-white border-slate-700',
        ],
        'nonaktif' => [
            'teks' => 'Tidak Diadakan',
            'tombol' => 'Tidak Diadakan',
            'konfirmasi' => $jenis === 'afektif'
                ? 'Tandai '.$label.' TIDAK DIADAKAN? Afektif dikeluarkan dari perhitungan nilai akhir dan dari progress peserta. Jawaban yang sudah masuk tidak dihapus.'
                : 'Tandai '.$label.' TIDAK DIADAKAN? Kartu tugas ini disembunyikan dari progress peserta. Jawaban yang sudah masuk tidak dihapus.',
            'aktifCls' => 'bg-amber-500 text-white border-amber-500',
        ],
    ];
@endphp

<div class="flex flex-col items-start sm:items-end gap-1.5 max-w-md" data-akses-isian-wrap="{{ $jenis }}">
    <form method="POST" action="{{ route('admin.events.akses-isian', [$event, $jenis]) }}"
          class="inline-flex flex-wrap items-center gap-2" data-akses-isian="{{ $jenis }}"
          onsubmit="const b = event.submitter; if (!b || !b.dataset.konfirmasi) return true; return confirm(b.dataset.konfirmasi);">
        @csrf
        <span class="text-[11px] font-semibold text-slate-500">Status:</span>
        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 shadow-2xs" role="group" aria-label="Status pengisian {{ $label }}">
            @foreach($opsi as $nilai => $o)
                @if($nilai === $statusSaatIni)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-[11px] font-bold border {{ $o['aktifCls'] }}" aria-current="true">
                        <span class="w-1.5 h-1.5 rounded-full bg-white/90" aria-hidden="true"></span>
                        {{ $o['teks'] }}
                    </span>
                @else
                    <button type="submit" name="status" value="{{ $nilai }}"
                            data-konfirmasi="{{ $o['konfirmasi'] }}"
                            class="inline-flex items-center px-2.5 py-1.5 rounded-md text-[11px] font-semibold border border-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition cursor-pointer whitespace-nowrap">
                        {{ $o['tombol'] }}
                    </button>
                @endif
            @endforeach
        </div>
    </form>
    <p class="text-[11px] leading-snug text-slate-500 sm:text-right">
        @if($jenis === 'afektif')
            Afektif <strong>bukan syarat kelulusan</strong>. Pilih <em>Tidak Diadakan</em> bila kegiatan ini tanpa kuesioner sikap: Afektif dikeluarkan dari perhitungan nilai akhir &amp; progress peserta.
        @else
            Pilih <em>Tidak Diadakan</em> bila kegiatan ini tanpa {{ $label }}: kartu tugasnya tidak muncul sebagai kewajiban di portal peserta.
        @endif
    </p>
</div>
