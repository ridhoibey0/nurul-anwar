@extends('layouts.admin')

@section('title', 'Guru')

@php
    $kolom = 'mt-2 block w-full rounded-2xl border-2 border-hijau-100 bg-white px-4 py-2.5 text-sm text-tinta focus:border-hijau-400 focus:outline-none';
    $kolomBerkas = 'mt-2 block w-full rounded-2xl border-2 border-dashed border-hijau-200 bg-hijau-50/50 px-4 py-2.5 text-sm text-tinta file:mr-4 file:rounded-full file:border-0 file:bg-hijau-700 file:px-4 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-hijau-800';
    $warnaInisial = ['bg-hijau-100 text-hijau-700', 'bg-kuning-100 text-koral-600', 'bg-koral-100 text-koral-600', 'bg-langit-200 text-hijau-800'];
@endphp

@section('content')
    {{-- Tambah --}}
    <form
        method="POST"
        action="{{ route('admin.guru.store') }}"
        enctype="multipart/form-data"
        class="rounded-[1.75rem] bg-white p-6 bayang-lembut"
    >
        @csrf

        <h2 class="font-display text-lg text-tinta">Tambah guru</h2>
        <p class="mt-1 text-sm text-tinta-lembut">
            Guru yang ditambahkan di sini langsung tampil di bagian Tim Pendidik pada
            halaman depan. Foto boleh menyusul; selama kosong, website menampilkan
            inisial nama.
        </p>

        <div class="mt-5 grid gap-4 md:grid-cols-[1fr_14rem_1fr_auto] md:items-end">
            <div>
                <label for="nama" class="block text-xs font-semibold text-tinta">Nama lengkap &amp; gelar</label>
                <input id="nama" name="nama" type="text" value="{{ old('nama') }}" required maxlength="120"
                       placeholder="Misal: Siti Aminah, S.Pd." class="{{ $kolom }}">
            </div>

            <div>
                <label for="peran" class="block text-xs font-semibold text-tinta">Jabatan</label>
                <input id="peran" name="peran" type="text" value="{{ old('peran', 'Guru') }}" required maxlength="80"
                       list="daftar-peran" class="{{ $kolom }}">
            </div>

            <div>
                <label for="foto" class="block text-xs font-semibold text-tinta">Foto (opsional &middot; maks. 8 MB)</label>
                <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" class="{{ $kolomBerkas }}">
            </div>

            <x-tombol type="submit" warna="koral" ikon="pengguna">Tambah</x-tombol>
        </div>

        @foreach (['nama', 'peran', 'foto'] as $kolomGalat)
            @error($kolomGalat)
                <p class="mt-3 text-sm font-semibold text-koral-600">{{ $message }}</p>
            @enderror
        @endforeach
    </form>

    <datalist id="daftar-peran">
        <option value="Kepala RA">
        <option value="Guru">
        <option value="Guru Pendamping">
        <option value="Guru TPA">
        <option value="Tenaga Kependidikan">
    </datalist>

    {{-- Daftar --}}
    @if ($daftar->isEmpty())
        <div class="mt-6 rounded-[1.75rem] bg-white p-12 text-center bayang-lembut">
            <p class="text-sm text-tinta-lembut">
                Belum ada guru. Selama kosong, bagian Tim Pendidik tidak tampil di halaman depan.
            </p>
        </div>
    @else
        <p class="mt-8 text-sm text-tinta-lembut">
            {{ $daftar->count() }} orang &middot;
            {{ $daftar->where('tampil', true)->count() }} tampil di beranda.
            Urutan di bawah ini sama dengan urutan di halaman depan.
        </p>

        <div class="mt-4 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($daftar as $i => $guru)
                @php
                    $bag = $errors->getBag('guru'.$guru->id);
                    $dariFormIni = (int) old('_guru') === $guru->id;
                @endphp

                <div
                    class="flex flex-col rounded-[1.75rem] bg-white bayang-lembut"
                    x-data="pengaturFoto({
                        src: @js($guru->foto_url),
                        x: {{ $dariFormIni ? (int) old('foto_x', $guru->foto_x) : $guru->foto_x }},
                        y: {{ $dariFormIni ? (int) old('foto_y', $guru->foto_y) : $guru->foto_y }},
                        zoom: {{ $dariFormIni ? (int) old('foto_zoom', $guru->foto_zoom) : $guru->foto_zoom }},
                    })"
                >
                    <div class="flex items-center gap-4 p-5 pb-0">
                        <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full ring-4 ring-hijau-100 {{ $guru->foto ? 'bg-hijau-100' : $warnaInisial[$i % 4] }} {{ $guru->tampil ? '' : 'opacity-40 grayscale' }}">
                            <img x-show="src" x-cloak :src="src" :style="gaya" @if ($guru->foto_url) src="{{ $guru->foto_url }}" style="{{ $guru->foto_gaya }}" @endif
                                 alt="{{ $guru->nama }}" class="h-full w-full object-cover" draggable="false">
                            <span x-show="!src" @if ($guru->foto_url) style="display:none" @endif class="font-display text-2xl" aria-hidden="true">{{ $guru->inisial }}</span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="truncate font-display text-base text-tinta">{{ $guru->nama }}</p>
                            <p class="text-xs text-tinta-lembut">{{ $guru->peran }}</p>
                            @unless ($guru->tampil)
                                <span class="mt-1.5 inline-flex rounded-full bg-tinta/80 px-2.5 py-0.5 text-[11px] font-semibold text-white">Disembunyikan</span>
                            @endunless
                        </div>

                        {{-- Form geser dibuat terpisah: form tidak boleh bersarang. --}}
                        <div class="flex shrink-0 flex-col gap-1.5">
                            @if ($i > 0)
                                <form method="POST" action="{{ route('admin.guru.geser', $guru) }}">
                                    @csrf
                                    <input type="hidden" name="arah" value="naik">
                                    <button type="submit" class="flex h-8 w-8 items-center justify-center rounded-full bg-hijau-50 text-tinta transition-colors hover:bg-hijau-100">
                                        <x-ikon nama="chevron-bawah" class="h-4 w-4 rotate-180" />
                                        <span class="sr-only">Geser ke depan</span>
                                    </button>
                                </form>
                            @endif

                            @if ($i < $daftar->count() - 1)
                                <form method="POST" action="{{ route('admin.guru.geser', $guru) }}">
                                    @csrf
                                    <input type="hidden" name="arah" value="turun">
                                    <button type="submit" class="flex h-8 w-8 items-center justify-center rounded-full bg-hijau-50 text-tinta transition-colors hover:bg-hijau-100">
                                        <x-ikon nama="chevron-bawah" class="h-4 w-4" />
                                        <span class="sr-only">Geser ke belakang</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('admin.guru.update', $guru) }}"
                        enctype="multipart/form-data"
                        class="flex-1 p-5"
                    >
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_guru" value="{{ $guru->id }}">

                        <label for="nama-{{ $guru->id }}" class="block text-xs font-semibold text-tinta">Nama lengkap &amp; gelar</label>
                        <input id="nama-{{ $guru->id }}" name="nama" type="text" required maxlength="120"
                               value="{{ $dariFormIni ? old('nama', $guru->nama) : $guru->nama }}" class="{{ $kolom }}">

                        <label for="peran-{{ $guru->id }}" class="mt-3 block text-xs font-semibold text-tinta">Jabatan</label>
                        <input id="peran-{{ $guru->id }}" name="peran" type="text" required maxlength="80" list="daftar-peran"
                               value="{{ $dariFormIni ? old('peran', $guru->peran) : $guru->peran }}" class="{{ $kolom }}">

                        <label for="foto-{{ $guru->id }}" class="mt-3 block text-xs font-semibold text-tinta">
                            {{ $guru->foto ? 'Ganti foto' : 'Unggah foto' }}
                        </label>
                        <input id="foto-{{ $guru->id }}" name="foto" type="file" accept="image/jpeg,image/png,image/webp" class="{{ $kolomBerkas }}"
                               @change="pilihBerkas($event)">

                        {{-- Pengatur posisi foto di dalam lingkaran --}}
                        <div x-show="src" x-cloak class="mt-4 rounded-2xl bg-hijau-50/60 p-4">
                            <p class="text-xs font-semibold text-tinta">Atur posisi foto</p>
                            <p class="mt-0.5 text-[11px] text-tinta-lembut">Seret foto di lingkaran, lalu atur perbesarannya. Klik Simpan bila sudah pas.</p>

                            <div class="mt-3 flex items-center gap-4">
                                <div
                                    class="relative h-32 w-32 shrink-0 cursor-grab touch-none select-none overflow-hidden rounded-full bg-hijau-100 ring-4 ring-white active:cursor-grabbing"
                                    @pointerdown="mulaiSeret($event)"
                                    @pointermove="seret($event)"
                                    @pointerup="selesaiSeret($event)"
                                    @pointercancel="selesaiSeret($event)"
                                >
                                    <img :src="src" :style="gaya" alt="" class="pointer-events-none h-full w-full object-cover" draggable="false">
                                </div>

                                <div class="min-w-0 flex-1">
                                    <label for="zoom-{{ $guru->id }}" class="flex justify-between text-[11px] font-semibold text-tinta">
                                        <span>Perbesar</span>
                                        <span x-text="zoom + '%'"></span>
                                    </label>
                                    <input id="zoom-{{ $guru->id }}" type="range" min="100" max="300" step="5" x-model.number="zoom"
                                           class="mt-1 w-full accent-koral-500">

                                    <button type="button" @click="aturUlang()" class="mt-2 text-xs font-semibold text-hijau-700 hover:underline">
                                        Kembalikan ke tengah
                                    </button>
                                </div>
                            </div>

                            <input type="hidden" name="foto_x" :value="x">
                            <input type="hidden" name="foto_y" :value="y">
                            <input type="hidden" name="foto_zoom" :value="zoom">
                        </div>

                        @if ($guru->foto)
                            <label class="mt-2 flex items-center gap-2 text-sm text-tinta">
                                <input type="checkbox" name="hapus_foto" value="1" class="h-4 w-4 rounded border-hijau-200 accent-koral-500">
                                Hapus foto, tampilkan inisial saja
                            </label>
                        @endif

                        <label class="mt-3 flex items-center gap-2 text-sm text-tinta">
                            <input type="checkbox" name="tampil" value="1" @checked($dariFormIni ? old('tampil') : $guru->tampil)
                                   class="h-4 w-4 rounded border-hijau-200 accent-koral-500">
                            Tampilkan di halaman depan
                        </label>

                        @foreach ($bag->all() as $pesan)
                            <p class="mt-3 text-sm font-semibold text-koral-600">{{ $pesan }}</p>
                        @endforeach

                        <x-tombol type="submit" warna="hijau" ukuran="sm" ikon="centang" class="mt-4">
                            Simpan
                        </x-tombol>
                    </form>

                    <form
                        method="POST"
                        action="{{ route('admin.guru.destroy', $guru) }}"
                        class="border-t border-hijau-100 px-5 py-3"
                        onsubmit="return confirm('Hapus {{ e(addslashes($guru->nama)) }} dari daftar guru? Fotonya ikut terhapus.')"
                    >
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-semibold text-koral-600 hover:underline">
                            <x-ikon nama="sampah" class="h-4 w-4" />
                            Hapus guru
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
@endsection
