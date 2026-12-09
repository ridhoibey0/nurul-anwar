@if ($guru->isNotEmpty())
<section id="guru" class="bg-krem py-16 sm:py-24">
    <div class="mx-auto w-full max-w-7xl px-5 sm:px-6 lg:px-10">
        <div class="rounded-[3rem] bg-white px-6 py-14 bayang-lembut sm:px-12">
            <x-judul
                rintisan="Tim pendidik"
                teks="{{ $guru->count() }} pendidik yang mendampingi anak-anak setiap hari."
                class="muncul"
            >
                Guru yang <span class="text-koral-500">sabar</span> dan telaten
            </x-judul>

            {{-- Daftar guru diatur dari Panel Admin > Guru. --}}
            <div class="muncul mt-14 flex flex-wrap justify-center gap-x-6 gap-y-10">
                @foreach ($guru as $i => $orang)
                    @php
                        $latar = [
                            'bg-hijau-100 text-hijau-700',
                            'bg-kuning-100 text-koral-600',
                            'bg-koral-100 text-koral-600',
                            'bg-langit-200 text-hijau-800',
                        ][$i % 4];
                    @endphp

                    <div class="flex w-[calc(50%-0.75rem)] flex-col items-center text-center sm:w-36">
                        <div class="flex h-24 w-24 items-center justify-center overflow-hidden rounded-full ring-4 ring-hijau-200 sm:h-28 sm:w-28 {{ $orang->foto_url ? 'bg-hijau-100' : $latar }}">
                            @if ($orang->foto_url)
                                <img src="{{ $orang->foto_url }}" alt="{{ $orang->nama }}" style="{{ $orang->foto_gaya }}" class="h-full w-full object-cover" loading="lazy">
                            @else
                                <span class="font-display text-2xl sm:text-3xl" aria-hidden="true">{{ $orang->inisial }}</span>
                            @endif
                        </div>

                        <p class="mt-4 font-display text-sm leading-snug text-tinta sm:text-base">{{ $orang->nama }}</p>
                        <p class="mt-1 text-xs text-tinta-lembut sm:text-sm">{{ $orang->peran }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endif
