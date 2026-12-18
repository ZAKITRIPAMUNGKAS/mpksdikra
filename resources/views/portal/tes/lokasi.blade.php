@extends('layouts.app')

@section('title', 'Verifikasi lokasi posttest')

@section('content')
@include('portal.tes.lokasi-script')
<div class="mx-auto my-8 max-w-lg rounded-xl border border-slate-200 bg-white p-6 sm:p-8">
    <h1 class="text-xl font-bold text-slate-900">Verifikasi lokasi posttest</h1>
    <p class="mt-2 text-sm text-slate-600">Aktifkan GPS dan beri izin lokasi pada browser saat berada di area {{ $event->nama_event }}.</p>
    @error('lokasi')<p class="mt-3 text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror
    <form method="POST" action="{{ route('portal.tes.verifikasi-lokasi', [$event, $tipe]) }}" class="mt-5"
          x-data="{ sibuk: false, pesan: '', async verifikasi() {
              if (this.sibuk) return;
              this.sibuk = true;
              this.pesan = '';
              const form = this.$el;
              try {
                  const lokasi = await lokasiPosttest();
                  for (const [kolom, nilai] of Object.entries(lokasi)) form.elements.namedItem(kolom).value = nilai;
                  form.submit();
              } catch (e) {
                  this.pesan = e.message;
                  this.sibuk = false;
              }
          } }" @submit.prevent="verifikasi()">
        @csrf
        <input type="hidden" name="lintang">
        <input type="hidden" name="bujur">
        <input type="hidden" name="akurasi">
        <p x-show="pesan" x-text="pesan" role="alert" class="mb-3 text-sm text-rose-700"></p>
        <button type="submit" :disabled="sibuk" class="rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                x-text="sibuk ? 'Memeriksa lokasi…' : 'Verifikasi dan buka posttest'">Verifikasi dan buka posttest</button>
    </form>
</div>
@endsection
