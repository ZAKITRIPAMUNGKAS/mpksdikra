@extends('layouts.app')

@section('title', 'Psikomotor — ' . $event->nama_event)

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route('admin.events.show', $event) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200/90 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-600 transition shadow-2xs mb-3">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Kembali ke {{ $event->nama_event }}
        </a>
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 sm:p-6 shadow-2xs relative overflow-hidden">
            <x-batik-corner position="top-right" class="w-36 h-36 text-[#005c8a] opacity-[0.18]" />
            <div class="relative z-10">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-sky-50 text-sky-800 border border-sky-200/80 mb-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-sky-500 animate-ping"></span>
                    Penilaian Keterampilan
                </span>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Rubrik &amp; Penilaian Psikomotor</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-xl font-normal">Penilaian observasi lapangan oleh fasilitator (Ibadah &amp; Outbound/Aktivitas)</p>
            </div>
        </div>
    </div>

    {{-- Aspect Template Manager Card --}}
    <div class="bg-white rounded-xl border border-slate-200/90 p-5 sm:p-6 shadow-2xs">
        <h2 class="font-bold text-slate-900 text-base mb-4 tracking-tight">Tambah Aspek Penilaian Baru</h2>
        <form method="POST" action="{{ route('admin.events.psikomotor.template', $event) }}" class="flex gap-3 flex-wrap items-end mb-6">
            @csrf
            <div class="flex-1 min-w-[220px]">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Nama Aspek / Perilaku</label>
                <input name="nama_aspek" required placeholder="Contoh: Ketepatan Gerakan Sholat, Kerjasama Regu"
                    class="w-full px-3.5 py-2 bg-slate-50/60 border border-slate-200/90 rounded-lg text-xs outline-none focus:bg-white focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Kategori</label>
                <select name="jenis" class="px-3.5 py-2 bg-slate-50/60 border border-slate-200/90 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 cursor-pointer transition">
                    <option value="ibadah">Ibadah</option>
                    <option value="outbound">Outbound</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Skor Maks</label>
                <input type="number" name="skor_maks" value="4" min="2" max="10" required
                    class="w-24 px-3.5 py-2 bg-slate-50/60 border border-slate-200/90 rounded-lg text-xs font-semibold text-center outline-none focus:bg-white focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition">
            </div>
            <button class="px-4 py-2 bg-sky-600 hover:bg-sky-700 active:bg-sky-800 text-white text-xs font-semibold rounded-lg shadow-2xs transition">
                + Tambah Aspek
            </button>
        </form>

        {{-- Existing Aspects Chips --}}
        <div>
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-2">Aspek Aktif:</span>
            <div class="flex flex-wrap gap-2">
                @forelse($templates as $t)
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200/90 bg-slate-50/70 text-xs shadow-2xs">
                    <span class="px-2 py-0.5 rounded-md bg-white font-semibold text-xs text-slate-600 uppercase border border-slate-200/90">{{ $t->jenis }}</span>
                    <span class="font-semibold text-slate-800">{{ $t->nama_aspek }}</span>
                    <span class="text-slate-400 font-mono">(maks {{ $t->skor_maks }})</span>
                    <form method="POST" action="{{ route('admin.events.psikomotor.template.destroy', [$event, $t]) }}" onsubmit="return confirm('Hapus aspek beserta seluruh nilai peserta?')">
                        @csrf @method('DELETE')
                        <button class="text-slate-400 hover:text-red-600 font-semibold ml-1 transition" title="Hapus Aspek">&times;</button>
                    </form>
                </div>
                @empty
                <p class="text-xs text-slate-400">Belum ada rubrik aspek yang ditambahkan.</p>
                @endforelse
            </div>
        </div>
    </div>

    @php
        $peserta->loadMissing('kelompokOutbound');
        $metaPeserta = $peserta->mapWithKeys(fn ($ep) => [
            (int) $ep->anggota_id => [
                'kelompok' => $ep->kelompokOutbound->nama_kelompok ?? null,
                'jk' => $ep->anggota->jenis_kelamin ?? null,
            ],
        ]);
        $daftarKelompok = $metaPeserta->pluck('kelompok')->filter()->unique()->sort()->values();
    @endphp

    {{-- Scoring Data Grid Card --}}
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-5 sm:p-6 space-y-4" x-data="psikomotorApp()">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
            <div>
                <h2 class="font-bold text-slate-900 text-base tracking-tight">Matriks Penilaian Peserta</h2>
                <p class="text-xs text-slate-500 font-normal">Isi nilai 1 s.d. Skor Maks. Sel kosong tidak disimpan (tidak dianggap 1). Baris yang berubah ditandai <span class="font-semibold text-amber-700">belum disimpan</span>.</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span x-show="jumlahBelumDisimpan > 0" x-cloak class="text-[11px] font-semibold text-amber-700" x-text="jumlahBelumDisimpan + ' baris belum disimpan'"></span>
                <button type="button" @click="saveAll()" :disabled="jumlahBelumDisimpan === 0 || savingAll"
                        class="px-3.5 py-2 min-h-[40px] rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition disabled:opacity-50 disabled:cursor-not-allowed">
                    <span x-text="savingAll ? 'Menyimpan…' : 'Simpan Semua'">Simpan Semua</span>
                </button>
            </div>
        </div>

        <div x-show="pesan.teks" x-cloak x-transition role="status" aria-live="polite"
             class="px-3 py-2 rounded-lg text-xs font-semibold border"
             :class="pesan.error ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'">
            <span x-text="pesan.teks"></span>
        </div>

        {{-- Filter --}}
        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2">
            <input type="search" x-model="filter.q" placeholder="Cari nama peserta…" aria-label="Cari nama peserta"
                   class="w-full sm:w-60 px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-lg text-xs outline-none focus:bg-white focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">
            <select x-model="filter.kelompok" aria-label="Filter kelompok"
                    class="px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-sky-500/20 cursor-pointer">
                <option value="">Semua kelompok</option>
                @foreach($daftarKelompok as $k)
                    <option value="{{ $k }}">{{ $k }}</option>
                @endforeach
                <option value="__tanpa">Tanpa kelompok</option>
            </select>
            <select x-model="filter.jk" aria-label="Filter jenis kelamin"
                    class="px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-sky-500/20 cursor-pointer">
                <option value="">L &amp; P</option>
                <option value="L">Laki-laki (L)</option>
                <option value="P">Perempuan (P)</option>
            </select>
            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 cursor-pointer">
                <input type="checkbox" x-model="filter.belum" class="rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                Hanya belum disimpan
            </label>
            <span class="text-[11px] text-slate-400 sm:ml-auto" x-text="barisTampil.length + ' dari ' + rows.length + ' peserta'"></span>
        </div>

        <div x-show="memuat" class="text-xs text-slate-400 text-center py-6">Memuat data penilaian…</div>

        <div class="overflow-x-auto" x-show="!memuat">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/90 text-xs font-semibold text-slate-500 uppercase tracking-wider text-left">
                        <th class="py-3 px-4 sticky left-0 bg-slate-50 z-10">Nama Kader</th>
                        <template x-for="t in templates" :key="t.id">
                            <th class="py-3 px-3 text-center whitespace-nowrap">
                                <span x-text="t.nama_aspek"></span>
                                <span class="block text-xs text-slate-400 font-normal">Maks <span x-text="t.skor_maks"></span></span>
                            </th>
                        </template>
                        <th class="py-3 px-3 text-center">Persentase</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="row in barisTampil" :key="row.anggota_id">
                        <tr class="transition duration-150" :class="row.error ? 'bg-rose-50/60' : (row.dirty ? 'bg-amber-50/60' : 'hover:bg-slate-50/60')">
                            <td class="py-3 px-4 sticky left-0 whitespace-nowrap text-xs sm:text-sm z-10"
                                :class="row.error ? 'bg-rose-50' : (row.dirty ? 'bg-amber-50' : 'bg-white')">
                                <span class="font-semibold text-slate-800" x-text="row.nama"></span>
                                <span class="block text-[11px] text-slate-400 font-normal" x-text="(row.jk || '-') + ' · ' + (row.kelompok || 'Tanpa kelompok')"></span>
                                <span x-show="row.dirty && !row.error" class="block text-[10px] font-bold text-amber-700 uppercase tracking-wide">● Belum disimpan</span>
                                <span x-show="row.error" class="block text-[10px] font-bold text-rose-700 whitespace-normal max-w-[220px]" x-text="row.error"></span>
                            </td>
                            <template x-for="t in templates" :key="t.id">
                                <td class="py-2.5 px-3 text-center">
                                    <input type="number" min="1" :max="t.skor_maks" step="1" inputmode="numeric"
                                        :value="row.scores[t.id] ?? ''"
                                        @input="ubahSkor(row, t, $event.target.value)"
                                        :class="skorValid(row.scores[t.id], t) ? 'border-slate-200/90' : 'border-rose-400 bg-rose-50'"
                                        :aria-label="t.nama_aspek + ' untuk ' + row.nama"
                                        class="w-16 px-2 py-1.5 bg-slate-50 border rounded-lg text-xs font-semibold text-center outline-none focus:bg-white focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition">
                                </td>
                            </template>
                            <td class="py-3 px-3 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-sky-50 text-sky-800 border border-sky-200 shadow-2xs" x-text="rowTotal(row) + '%'"></span>
                                <span x-show="terisi(row) < templates.length" class="block text-[10px] text-slate-400 mt-0.5" x-text="terisi(row) + '/' + templates.length + ' aspek'"></span>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <button type="button" @click="save(row)" :disabled="row.saving || !row.dirty"
                                        class="px-3.5 py-1.5 min-h-[36px] rounded-lg bg-sky-600 hover:bg-sky-700 active:bg-sky-800 text-white text-xs font-semibold shadow-2xs transition disabled:opacity-40 disabled:cursor-not-allowed">
                                    <span x-text="row.saving ? 'Menyimpan…' : 'Simpan'">Simpan</span>
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <p x-show="!memuat && rows.length === 0" class="text-xs text-slate-400 text-center py-10">Belum ada data peserta atau aspek yang disiapkan.</p>
        <p x-show="!memuat && rows.length > 0 && barisTampil.length === 0" x-cloak class="text-xs text-slate-400 text-center py-6">Tidak ada peserta yang cocok dengan filter.</p>
        <p class="text-[11px] text-slate-400">Catatan: mengosongkan sel yang sudah tersimpan tidak menghapus nilai lama di server.</p>
    </div>
</div>

<script>
function psikomotorApp() {
    const meta = @json((object) $metaPeserta->all());
    return {
        templates: @json($templates->map(fn($t) => ['id' => $t->id, 'nama_aspek' => $t->nama_aspek, 'skor_maks' => (int) $t->skor_maks])),
        rows: [],
        memuat: true,
        savingAll: false,
        filter: { q: '', kelompok: '', jk: '', belum: false },
        pesan: { teks: '', error: false, timer: null },
        async init() {
            window.addEventListener('beforeunload', (e) => {
                if (this.jumlahBelumDisimpan > 0) { e.preventDefault(); e.returnValue = ''; }
            });
            try {
                const res = await fetch(@json(route('admin.events.psikomotor.data', $event)), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                this.templates = data.templates.map(t => ({ id: t.id, nama_aspek: t.nama_aspek, skor_maks: parseInt(t.skor_maks) }));
                this.rows = data.rows.map(r => {
                    const m = meta[r.anggota_id] || {};
                    const scores = {};
                    this.templates.forEach(t => {
                        const v = r.scores ? r.scores[t.id] : null;
                        scores[t.id] = (v === null || v === undefined || v === '') ? null : parseInt(v);
                    });
                    return { ...r, scores, kelompok: m.kelompok || null, jk: m.jk || null, dirty: false, saving: false, error: '' };
                });
            } catch (e) {
                this.tampilPesan('Gagal memuat data penilaian (' + e.message + '). Muat ulang halaman.', true, 0);
            } finally {
                this.memuat = false;
            }
        },
        get barisTampil() {
            const q = this.filter.q.toLowerCase().trim();
            return this.rows.filter(r => {
                if (q && !(r.nama || '').toLowerCase().includes(q)) return false;
                if (this.filter.kelompok === '__tanpa' && r.kelompok) return false;
                if (this.filter.kelompok && this.filter.kelompok !== '__tanpa' && r.kelompok !== this.filter.kelompok) return false;
                if (this.filter.jk && r.jk !== this.filter.jk) return false;
                if (this.filter.belum && !r.dirty) return false;
                return true;
            });
        },
        get jumlahBelumDisimpan() {
            return this.rows.filter(r => r.dirty).length;
        },
        tampilPesan(teks, error = false, durasi = 3500) {
            clearTimeout(this.pesan.timer);
            this.pesan = { teks, error, timer: null };
            if (durasi > 0) this.pesan.timer = setTimeout(() => { this.pesan.teks = ''; }, durasi);
        },
        skorValid(v, t) {
            if (v === null || v === undefined || v === '') return true;
            return Number.isInteger(v) && v >= 1 && v <= t.skor_maks;
        },
        ubahSkor(row, t, raw) {
            const s = String(raw).trim();
            row.scores[t.id] = s === '' ? null : Number(s);
            row.dirty = true;
            row.error = '';
        },
        terisi(row) {
            return this.templates.filter(t => row.scores[t.id] !== null && row.scores[t.id] !== undefined).length;
        },
        rowTotal(row) {
            const maks = this.templates.reduce((s, t) => s + t.skor_maks, 0);
            if (maks === 0) return 0;
            const total = this.templates.reduce((s, t) => s + (this.skorValid(row.scores[t.id], t) ? (row.scores[t.id] || 0) : 0), 0);
            return Math.round((total / maks) * 100);
        },
        async save(row, diam = false) {
            const salah = this.templates.filter(t => !this.skorValid(row.scores[t.id], t));
            if (salah.length) {
                row.error = 'Nilai tidak valid: ' + salah.map(t => t.nama_aspek + ' (1–' + t.skor_maks + ')').join(', ');
                if (!diam) this.tampilPesan(row.nama + ': ' + row.error, true, 6000);
                return false;
            }
            const scores = this.templates
                .filter(t => row.scores[t.id] !== null && row.scores[t.id] !== undefined)
                .map(t => ({ template_id: t.id, skor: row.scores[t.id] }));
            if (!scores.length) {
                row.error = 'Belum ada nilai yang diisi.';
                if (!diam) this.tampilPesan(row.nama + ': belum ada nilai yang diisi.', true);
                return false;
            }
            row.saving = true;
            row.error = '';
            try {
                const res = await fetch(@json(route('admin.events.psikomotor.save', $event)), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ anggota_id: row.anggota_id, scores }),
                });
                if (!res.ok) {
                    let detail = 'HTTP ' + res.status;
                    try {
                        const j = await res.json();
                        const errs = j.errors ? Object.values(j.errors).flat() : [];
                        detail = errs[0] || j.message || detail;
                    } catch (e) {}
                    if (res.status === 419) detail = 'Sesi login kedaluwarsa, muat ulang halaman.';
                    throw new Error(detail);
                }
                row.dirty = false;
                if (!diam) this.tampilPesan('✓ Nilai ' + row.nama + ' tersimpan.');
                return true;
            } catch (e) {
                row.error = 'Gagal menyimpan: ' + (e.message || 'periksa koneksi');
                if (!diam) this.tampilPesan(row.nama + ' — ' + row.error, true, 6000);
                return false;
            } finally {
                row.saving = false;
            }
        },
        async saveAll() {
            const target = this.rows.filter(r => r.dirty);
            if (!target.length) return;
            this.savingAll = true;
            let ok = 0;
            for (const row of target) {
                if (await this.save(row, true)) ok++;
            }
            this.savingAll = false;
            const gagal = target.length - ok;
            this.tampilPesan(gagal
                ? ok + ' baris tersimpan, ' + gagal + ' gagal. Periksa baris bertanda merah.'
                : '✓ ' + ok + ' baris tersimpan.', gagal > 0, gagal ? 8000 : 3500);
        },
    }
}
</script>
@endsection
