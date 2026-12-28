@props(['publications' => collect()])

@php
    $publicationCollection = collect($publications)->take(2)->values();
@endphp

<section id="riset-publikasi" class="scroll-mt-20 bg-white py-6 sm:py-8" aria-labelledby="home-publications-title">
    <div class="section-shell grid items-center gap-6 lg:grid-cols-3 lg:gap-8">
        <div class="home-publication-intro flex min-w-0 flex-col items-start gap-2 lg:pr-3">
            <div class="max-w-3xl">
                <p class="home-section-eyebrow">Pengetahuan Terbitan</p>
                <h2 id="home-publications-title" class="home-section-title">Riset &amp; Publikasi Pilihan</h2>
                <p class="home-section-description">Kumpulan artikel jurnal karya tim Edulaw Project tentang hukum dan ketatanegaraan.</p>
            </div>
            <a href="{{ route('publications.index') }}" class="home-section-link inline-flex">Lihat Semua Publikasi →</a>
        </div>

        @if ($publicationCollection->isNotEmpty())
            <div class="grid min-w-0 gap-x-6 gap-y-3 sm:grid-cols-2 lg:col-span-2">
                @foreach ($publicationCollection as $publication)
                    @php
                        $typeName = $publication->type?->name ?? 'Publikasi';
                        $publicationDate = $publication->publication_date_display;
                        $authorNames = $publication->authors
                            ->pluck('name')
                            ->map(fn ($name): string => trim((string) $name))
                            ->filter()
                            ->take(2)
                            ->join(', ');
                    @endphp

                    <article data-home-publication class="{{ $loop->index >= 1 ? 'max-sm:hidden ' : '' }}group min-w-0 border-y border-slate-200 transition duration-200 hover:border-slate-300 hover:bg-slate-50/70">
                        <a href="{{ route('publications.show', $publication->slug) }}" aria-label="Lihat publikasi: {{ $publication->title }}" class="flex h-full items-center gap-4 py-4 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-amber">
                            <div class="relative w-[68px] shrink-0 self-stretch overflow-hidden rounded-md sm:w-[72px]">
                                <x-home.media-fallback kind="publication" />
                                @if ($publication->cover_image_url)
                                    <x-responsive-image :src="$publication->cover_image_url" alt="Sampul {{ $publication->title }}" :widths="[96, 160, 240]" sizes="64px" width="160" height="214" class="absolute inset-0 size-full object-cover" onerror="this.remove()" />
                                @endif
                            </div>

                            <div class="flex min-w-0 flex-1 flex-col justify-center">
                                <p class="home-card-kicker">{{ $typeName }}</p>
                                <h3 class="type-role-card mt-2  font-bold text-brand-navy transition group-hover:text-brand-teal">{{ $publication->title }}</h3>
                                <div class="home-publication-meta mt-3 grid grid-cols-2 items-start gap-3 text-slate-500">
                                    @if ($authorNames !== '')<span class="col-start-1 row-start-1 min-w-0 break-words text-left">{{ $authorNames }}</span>@endif
                                    @if (filled($publicationDate) && $publicationDate !== 'Belum diketahui' && $publicationDate !== '-')<span class="col-start-2 row-start-1 min-w-0 break-words text-right">{{ $publicationDate }}</span>@endif
                                </div>
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>
        @else
            <div class="home-empty-state lg:col-span-2">
                <p class="text-sm leading-normal text-slate-600">Publikasi sedang disiapkan.</p>
                <a href="{{ route('publications.index') }}" class="home-section-link mt-3">Buka Repositori →</a>
            </div>
        @endif

    </div>
</section>
