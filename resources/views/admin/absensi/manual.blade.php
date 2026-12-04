@extends('layouts.app')

@section('title', 'Presensi Checklist: ' . $sesi->nama_sesi . ' — ' . $event->nama_event)

@section('content')
@php
    $barisAwal = [];
    foreach ($peserta as $p) {
        $rec = $absensiMap->get($p->anggota_id);
        $barisAwal[(int) $p->anggota_id] = [
            'hadir' => ! is_null($rec),
            'metode' => $rec ? ucfirst($rec->metode ?? 'manual') : null,
            'waktu' => ($rec && $rec->waktu_scan) ? \Carbon\Carbon::parse($rec->waktu_scan)->format('H:i:s') : null,
            'busy' => false,
        ];
    }
@endphp
<div class="space-y-6" x-data="{
    search: '',
    statusFilter: 'all',
    totalPeserta: {{ (int) $totalPeserta }},
    totalHadir: {{ (int) $totalHadir }},
    rows: @js((object) $barisAwal),
    toast: { show: false, pesan: '', error: false, undoId: null, timer: null },
    get persen() { return this.totalPeserta > 0 ? Math.round((this.totalHadir / this.totalPeserta) * 100) : 0; },
    matches(nama, nbm, hadir) {
        const q = this.search.toLowerCase().trim();
        const matchText = !q || nama.toLowerCase().includes(q) || nbm.toLowerCase().includes(q);
        const matchStatus = this.statusFilter === 'all' ||
            (this.statusFilter === 'hadir' && hadir) ||
            (this.statusFilter === 'belum' && !hadir);
        return matchText && matchStatus;
    },
    jam(w) {
        if (!w) return null;
        const s = String(w);
        if (/T.*(Z|[+-]\d{2}:?\d{2})$/.test(s)) {
            const d = new Date(s);
            if (!isNaN(d)) return d.toLocaleTimeString('en-GB', { hour12: false, timeZone: 'Asia/Jakarta' });
        }
        const m = s.match(/(\d{2}:\d{2}(:\d{2})?)/);
        return m ? m[1] : s;
    },
    tampilToast(pesan, error = false, undoId = null) {
        clearTimeout(this.toast.timer);
        this.toast = { show: true, pesan, error, undoId, timer: null };
        this.toast.timer = setTimeout(() => { this.toast.show = false; }, undoId ? 7000 : 3500);
    },
    async toggle(id, url, nama, dariUndo = false) {
        const row = this.rows[id];
        if (!row || row.busy) return;
        const tadinyaHadir = row.hadir;
        row.busy = true;
        try {
            const res = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                },
            });
            const ct = res.headers.get('content-type') || '';
            if (!ct.includes('application/json')) {
                if (res.ok) { window.location.reload(); return; }
                throw new Error(res.status === 419 ? 'Sesi login kedaluwarsa. Muat ulang halaman.' : 'Gagal menyimpan presensi (HTTP ' + res.status + ').');
            }
            const data = await res.json();
            if (!res.ok || data.ok === false) throw new Error(data.message || 'Gagal menyimpan presensi.');
            row.hadir = !!data.hadir;
            row.waktu = row.hadir ? this.jam(data.waktu_scan) : null;
            row.metode = row.hadir ? 'Manual' : null;
            if (typeof data.total_hadir === 'number') {
                this.totalHadir = data.total_hadir;
            } else if (row.hadir !== tadinyaHadir) {
                this.totalHadir += row.hadir ? 1 : -1;
            }
            const dibatalkan = tadinyaHadir && !row.hadir && !dariUndo;
            this.tampilToast(data.message || (row.hadir ? nama + ' dicatat hadir.' : 'Presensi ' + nama + ' dibatalkan.'), false, dibatalkan ? { id, url, nama } : null);
        } catch (e) {
            this.tampilToast(e.message || 'Gagal menyimpan presensi. Periksa koneksi.', true);
        } finally {
            row.busy = false;
        }
    },
    urungkan() {
        const u = this.toast.undoId;
        if (!u) return;
        this.toast.show = false;
        this.toggle(u.id, u.url, u.nama, true);
    }
}">

    {{-- Breadcrumb & Back --}}
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.events.show', $event) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition shadow-2xs">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke {{ $event->nama_event }}</span>
            </a>
            <span class="text-slate-300">/</span>
            <span class="text-xs font-medium text-slate-500">Sesi {{ sprintf('%02d', $sesi->urutan) }}</span>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.events.absensi.scan', [$event, $sesi]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-50 text-sky-900 hover:bg-sky-100 border border-sky-200 text-xs font-semibold transition shadow-2xs">
                <svg class="w-3.5 h-3.5 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                <span>Mode Scanner QR</span>
            </a>
            <a href="{{ route('admin.events.absensi.cetak', [$event, $sesi]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold transition shadow-2xs">
                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Lembar PDF</span>
            </a>
        </div>
    </div>

    {{-- Session Banner & Statistics --}}
    <div class="bg-white rounded-xl border border-slate-200/90 p-5 sm:p-6 shadow-2xs relative overflow-hidden">
        <x-batik-corner position="top-right" class="w-36 h-36 text-[#005c8a] opacity-[0.20]" />
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-1">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200 mb-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    Presensi Manual / Checklist
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                    {{ $sesi->nama_sesi }}
                </h1>
                <p class="text-xs text-slate-500 font-medium flex items-center gap-2 flex-wrap">
                    <span>Sesi {{ sprintf('%02d', $sesi->urutan) }} &bull; {{ ucfirst($sesi->jenis) }}</span>
                    @if($sesi->pemateri)<span class="text-slate-300">&bull;</span><span><b>Narasumber:</b> {{ $sesi->pemateri }}</span>@endif
                    @if($sesi->tanggal)<span class="text-slate-300">&bull;</span><span>{{ $sesi->tanggal->format('d/m/Y') }}</span>@endif
                    @if($sesi->jam_mulai)<span class="text-slate-300">&bull;</span><span>{{ $sesi->jam_mulai }} @if($sesi->jam_selesai)- {{ $sesi->jam_selesai }}@endif WIB</span>@endif
                </p>
            </div>

            {{-- Metric Card --}}
            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-4 min-w-[240px] shrink-0 space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-500 font-semibold uppercase tracking-wider">Tingkat Kehadiran</span>
                    <span class="font-extrabold text-[#063A60] text-sm" aria-live="polite" data-total-hadir>
                        <span x-text="totalHadir">{{ $totalHadir }}</span> / {{ $totalPeserta }}
                        <span class="text-slate-400 font-normal">(<span x-text="persen">{{ $totalPeserta > 0 ? round(($totalHadir / $totalPeserta) * 100) : 0 }}</span>%)</span>
                    </span>
                </div>
                <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden">
                    <div class="bg-emerald-500 h-2.5 rounded-full transition-all duration-300"
                         :style="'width: ' + Math.min(100, persen) + '%'"
                         style="width: {{ $totalPeserta > 0 ? min(100, round(($totalHadir / $totalPeserta) * 100)) : 0 }}%"></div>
                </div>
                <p class="text-[11px] text-slate-500">
                    <span x-text="totalPeserta - totalHadir">{{ $totalPeserta - $totalHadir }}</span> peserta belum tercatat hadir.
                </p>
            </div>
        </div>
    </div>

    {{-- Fast Actions Toolbar (1-Click Bulk & Copy Previous Session) --}}
    <div class="bg-gradient-to-r from-sky-50 via-indigo-50 to-emerald-50 rounded-xl border border-sky-200/80 p-4 sm:p-5 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase tracking-wider text-sky-900 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    Aksi Cepat Presensi (Sesi Berdekatan)
                </span>
                <p class="text-xs text-slate-600 max-w-xl">
                    Jika ada 2 sesi berurutan di ruangan yang sama, Anda tidak perlu scan ulang. Gunakan tombol centang semua atau salin dari sesi sebelumnya.
                </p>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap">
                {{-- Bulk All Button --}}
                <form method="POST" action="{{ route('admin.events.absensi.bulk-all', [$event, $sesi]) }}"
                      @submit="if (!confirm('Tandai SEMUA ' + (totalPeserta - totalHadir) + ' peserta yang belum hadir menjadi HADIR pada sesi ini?')) $event.preventDefault()">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[44px] rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-2xs transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>⚡ Tandai Semua Hadir (<span x-text="totalPeserta - totalHadir">{{ $totalPeserta - $totalHadir }}</span>)</span>
                    </button>
                </form>

                {{-- Copy from Previous Session Dropdown Form --}}
                @if($previousSessions->isNotEmpty())
                <form method="POST" action="{{ route('admin.events.absensi.copy', [$event, $sesi]) }}"
                      class="inline-flex items-center gap-1.5 bg-white p-1 rounded-lg border border-slate-300 shadow-2xs"
                      onsubmit="return confirm('Salin daftar kehadiran dari sesi terpilih ke sesi ini?')">
                    @csrf
                    <select name="source_sesi_id" required class="text-xs font-semibold text-slate-700 border-none bg-transparent outline-none py-1 px-2 cursor-pointer focus:ring-0">
                        <option value="">-- Salin dari Sesi Lain --</option>
                        @foreach($previousSessions as $ps)
                        <option value="{{ $ps->id }}">Sesi {{ $ps->urutan }}: {{ Str::limit($ps->nama_sesi, 28) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-2.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-md transition cursor-pointer">
                        Salin
                    </button>
                </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Main Checklist Table Card --}}
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        {{-- Search and Filter Toolbar --}}
        <div class="p-4 sm:p-5 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="relative flex-1 sm:max-w-sm">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input
                       x-model="search"
                       type="search" placeholder="Cari nama peserta atau NBM..."
                       class="w-full pl-9 pr-3.5 py-2 min-h-[44px] sm:min-h-0 bg-slate-50 border border-slate-200/90 rounded-lg text-sm sm:text-xs outline-none focus:bg-white focus:ring-2 focus:ring-[#063A60]/20 focus:border-[#063A60] transition">
            </div>

            <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5">
                <button type="button"
                        @click="statusFilter = 'all'"
                        :class="statusFilter === 'all' ? 'bg-[#063A60] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                        class="px-2.5 py-1.5 min-h-[44px] sm:min-h-0 rounded-lg text-xs font-semibold transition cursor-pointer">
                    Semua ({{ $totalPeserta }})
                </button>
                <button type="button"
                        @click="statusFilter = 'hadir'"
                        :class="statusFilter === 'hadir' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                        class="px-2.5 py-1.5 min-h-[44px] sm:min-h-0 rounded-lg text-xs font-semibold transition cursor-pointer">
                    Hadir (<span x-text="totalHadir">{{ $totalHadir }}</span>)
                </button>
                <button type="button"
                        @click="statusFilter = 'belum'"
                        :class="statusFilter === 'belum' ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                        class="px-2.5 py-1.5 min-h-[44px] sm:min-h-0 rounded-lg text-xs font-semibold transition cursor-pointer">
                    Belum (<span x-text="totalPeserta - totalHadir">{{ $totalPeserta - $totalHadir }}</span>)
                </button>
            </div>
        </div>

        {{-- Table --}}
        <div class="sm:overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase tracking-wider text-left">
                        <th class="hidden sm:table-cell py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-3 sm:px-4">Peserta</th>
                        <th class="hidden md:table-cell py-3 px-4">Cabang / Instansi</th>
                        <th class="hidden sm:table-cell py-3 px-4 text-center">Status Kehadiran</th>
                        <th class="hidden md:table-cell py-3 px-4 text-center">Waktu Presensi</th>
                        <th class="py-3 px-3 sm:px-4 text-center w-32 sm:w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($peserta as $index => $p)
                    @php
                        $aid = (int) $p->anggota_id;
                        $nama = $p->anggota->nama_lengkap ?? '-';
                        $nbm = $p->anggota->nbm ?? '-';
                        $foto = $p->anggota->foto_url ?? null;
                        $urlToggle = route('admin.events.absensi.toggle', [$event, $sesi, $aid]);
                        $isHadir = $barisAwal[$aid]['hadir'] ?? false;
                        $r = 'rows['.$aid.']';
                    @endphp
                    <tr x-show="matches(@js($nama), @js($nbm), {{ $r }}.hadir)"
                        :class="{{ $r }}.hadir ? 'bg-emerald-50/30' : ''"
                        class="hover:bg-slate-50/80 transition {{ $isHadir ? 'bg-emerald-50/30' : '' }}">
                        <td class="hidden sm:table-cell py-3 px-4 text-center font-mono text-slate-400">
                            {{ $index + 1 }}
                        </td>
                        <td class="py-3 px-3 sm:px-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-slate-200 shrink-0 overflow-hidden border border-slate-300/80 flex items-center justify-center font-bold text-slate-600 text-xs">
                                    @if($foto)
                                    <img src="{{ $foto }}" alt="{{ $nama }}" class="w-full h-full object-cover">
                                    @else
                                    {{ strtoupper(substr($nama, 0, 2)) }}
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 text-xs sm:text-sm break-words">{{ $nama }}</div>
                                    <div class="font-mono text-[11px] text-slate-500">NBM: {{ $nbm }}</div>
                                    <div class="sm:hidden mt-0.5 text-[11px] font-semibold {{ $isHadir ? 'text-emerald-700' : 'text-slate-400' }}"
                                         :class="{{ $r }}.hadir ? 'text-emerald-700' : 'text-slate-400'"
                                         x-text="{{ $r }}.hadir ? ('Hadir' + ({{ $r }}.waktu ? ' · ' + {{ $r }}.waktu : '')) : 'Belum hadir'">{{ $isHadir ? 'Hadir' : 'Belum hadir' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="hidden md:table-cell py-3 px-4 text-slate-600">
                            {{ $p->anggota->cabang ?? '-' }}
                        </td>
                        <td class="hidden sm:table-cell py-3 px-4 text-center">
                            <span x-show="{{ $r }}.hadir" @if(! $isHadir) style="display:none" @endif
                                  class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Hadir (<span x-text="{{ $r }}.metode || 'Manual'">{{ $barisAwal[$aid]['metode'] ?? 'Manual' }}</span>)</span>
                            </span>
                            <span x-show="!{{ $r }}.hadir" @if($isHadir) style="display:none" @endif
                                  class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-500 border border-slate-200">
                                Belum Hadir
                            </span>
                        </td>
                        <td class="hidden md:table-cell py-3 px-4 text-center font-mono text-[11px] text-slate-500"
                            x-text="{{ $r }}.hadir && {{ $r }}.waktu ? {{ $r }}.waktu + ' WIB' : '-'">{{ ($barisAwal[$aid]['waktu'] ?? null) ? $barisAwal[$aid]['waktu'].' WIB' : '-' }}</td>
                        <td class="py-2 px-3 sm:px-4 text-center">
                            <form method="POST" action="{{ $urlToggle }}"
                                  @submit.prevent="toggle({{ $aid }}, @js($urlToggle), @js($nama))">
                                @csrf
                                <button type="submit"
                                        :disabled="{{ $r }}.busy"
                                        :class="{{ $r }}.hadir ? 'bg-white hover:bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-600'"
                                        class="w-full inline-flex items-center justify-center gap-1.5 px-3 min-h-[44px] rounded-lg border text-xs font-bold transition shadow-2xs cursor-pointer disabled:opacity-60 disabled:cursor-wait {{ $isHadir ? 'bg-white text-rose-700 border-rose-200' : 'bg-emerald-600 text-white border-emerald-600' }}"
                                        :title="{{ $r }}.hadir ? 'Batalkan status hadir' : 'Tandai hadir'">
                                    <svg x-show="{{ $r }}.busy" style="display:none" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path fill="currentColor" class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                                    <span x-text="{{ $r }}.hadir ? 'Batal Hadir' : 'Centang Hadir'">{{ $isHadir ? 'Batal Hadir' : 'Centang Hadir' }}</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-10 text-center text-slate-400">
                            Belum ada peserta terdaftar pada kegiatan ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Toast hasil checklist + urungkan --}}
    <div x-show="toast.show" x-cloak x-transition.opacity
         class="fixed inset-x-3 bottom-4 sm:inset-x-auto sm:right-5 sm:bottom-5 z-50 sm:max-w-sm"
         role="status" aria-live="polite">
        <div class="flex items-center gap-3 px-4 py-3 rounded-xl shadow-lg text-xs font-semibold text-white"
             :class="toast.error ? 'bg-rose-700' : 'bg-slate-900'">
            <span class="flex-1" x-text="toast.pesan"></span>
            <button type="button" x-show="toast.undoId" @click="urungkan()"
                    class="shrink-0 px-3 min-h-[40px] rounded-lg bg-white/15 hover:bg-white/25 text-amber-300 font-bold uppercase tracking-wide">
                Urungkan
            </button>
            <button type="button" @click="toast.show = false" class="shrink-0 w-8 h-8 inline-flex items-center justify-center rounded-lg hover:bg-white/10" aria-label="Tutup notifikasi">&times;</button>
        </div>
    </div>
</div>
@endsection
