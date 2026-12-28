@extends('layouts.app')

@php
    $indexReady = $isIndexable ?? \App\Support\PublicContentQuality::insight($insight);
@endphp

@section('title', $insight->seo_title ?: $insight->title)
@section('meta_description', $insight->seo_description ?: \Illuminate\Support\Str::limit(strip_tags($insight->excerpt ?: ($insight->content ?? '')), 160) ?: 'Editorial Edulaw Project menyajikan analisis hukum yang relevan, jernih, dan mudah dipahami.')
@section('canonical_url', route('insights.show', $insight->slug))
@section('robots', $indexReady ? '' : 'noindex,follow')
@section('og_type', 'article')
@section('og_image', edulaw_file_url($insight->og_image ?: $insight->cover_image, 'images/hero/hero-edulaw.jpg'))
@section('og_image_alt', $insight->title)

@push('head')
    <x-structured-data :data="\App\Support\StructuredData::article($insight)" />
    <x-structured-data :data="\App\Support\StructuredData::breadcrumbs([
        ['name' => 'Beranda', 'url' => route('home')],
        ['name' => 'Editorial', 'url' => route('insights.index')],
        ['name' => $insight->title, 'url' => route('insights.show', $insight->slug)],
    ])" />
@endpush

@push('styles')
<style>
    .article-byline { display: flex; flex-wrap: wrap; justify-content: center; gap: 0 .4em; margin-top: 24px; color: rgb(255 255 255 / .85); font-size: 1rem; line-height: 1.6; }
    .article-byline :is(a, strong) { color: #fff; font-weight: 700; }
    .article-byline a { text-decoration: underline; text-decoration-color: rgb(255 255 255 / .45); text-underline-offset: 4px; }
    .article-byline a:hover { text-decoration-color: currentColor; }
    .article-note { margin-top: 2rem; padding: 1.25rem 1.5rem; border: 1px solid #dbe2ea; border-radius: 12px; background: #fff; color: #475569; }
    #main-content .article-note h2 { color: #0f2a4a; font-size: 1.05rem; font-weight: 700; }
    .article-note p { margin-top: .6rem; font-size: .95rem; line-height: 1.7; overflow-wrap: anywhere; }
    .article-copy { min-height: 44px; margin-top: .9rem; padding: 0 1rem; border: 1px solid #cbd5e1; border-radius: 10px; color: #253b66; font-size: .9rem; font-weight: 700; }
    .article-copy:hover { background: #f1f5f9; }
    .article-copy:focus-visible, .article-byline a:focus-visible { outline: 2px solid #d9a441; outline-offset: 3px; }
</style>
@endpush

@push('scripts')
<script>
    (() => {
        const button = document.querySelector('[data-copy-citation]');
        if (! button || ! navigator.clipboard) return;
        const status = document.querySelector('[data-copy-status]');
        button.hidden = false;
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(document.getElementById('article-citation').textContent.trim());
                button.textContent = status.textContent = 'Sitasi tersalin';
            } catch {
                button.textContent = status.textContent = 'Gagal menyalin, pilih teksnya secara manual';
            }
            setTimeout(() => { button.textContent = 'Salin sitasi'; status.textContent = ''; }, 2500);
        });
    })();
</script>
@endpush

@section('content')
@php
    $readingTime = function ($item) {
        $format = $item?->article_format ? $item->article_format->label() . ' · ' : '';

        if ($item?->reading_time) {
            return $format . $item->reading_time . ' menit baca';
        }

        $words = str_word_count(strip_tags($item?->content ?? ''));

        return $format . max(1, (int) ceil($words / 200)) . ' menit baca';
    };

    $coverImage = $insight->cover_image_url;
    $categoryName = $insight->display_type;
    $publishedDate = $insight->published_at?->locale('id')?->translatedFormat('d F Y') ?? 'Belum dijadwalkan';
    $description = $insight->excerpt
        ?: (strip_tags($insight->content ?? ''))
        ?: 'Editorial Edulaw Project menyajikan analisis hukum yang relevan, jernih, dan mudah dipahami.';
    $primaryAuthor = $insight->authors
        ->filter(fn ($author) => $author->is_active !== false)
        ->sortBy(fn ($author) => $author->pivot?->author_order ?? 999)
        ->first();
    $authorName = $primaryAuthor?->name ?: 'Penulis tidak tercantum';
    $authorInstitution = collect([$primaryAuthor?->position, $primaryAuthor?->institution])->filter()->join(' · ') ?: 'Edulaw Project';
    $authorPhoto = $primaryAuthor?->photo_url;
    $authorProfileUrl = $primaryAuthor && \App\Models\Author::query()->publicProfile()->whereKey($primaryAuthor->id)->exists()
        ? route('profiles.show', $primaryAuthor->slug)
        : null;
    $editorName = $insight->assignedEditor?->name ?: $insight->reviewer?->name;
    $updatedDate = $insight->publicRevisionDate()?->locale('id')->translatedFormat('d F Y');
    $publicAuthors = $insight->authors
        ->filter(fn ($author) => $author->is_active !== false && filled($author->name))
        ->sortBy(fn ($author) => $author->pivot?->author_order ?? 999)
        ->values();
    $publicProfileIds = \App\Models\Author::query()->publicProfile()->whereKey($publicAuthors->modelKeys())->pluck('id')->all();
    $citation = \App\Support\ArticleCitation::make($insight, $publicAuthors->pluck('name'));
    $disclosure = trim((string) $insight->disclosure);
    $additionalAuthorsCount = max($insight->authors->count() - 1, 0);
    $authorInitials = \Illuminate\Support\Str::of($authorName)
        ->explode(' ')
        ->filter()
        ->map(fn ($part) => \Illuminate\Support\Str::substr($part, 0, 1))
        ->take(2)
        ->implode('');
    $preparedFootnotes = app(\App\Services\InsightFootnoteService::class)->prepareForPublic($insight);
    $preparedArticle = \App\Support\ArticleContent::prepare($preparedFootnotes['html']);
    $articleFootnotes = $preparedFootnotes['footnotes'];
    $articleHeadings = collect($preparedArticle['headings'])
        ->where('level', 2)
        ->values();
    $relatedInsights = $relatedInsights ?? collect();
    $displayRelatedInsights = $relatedInsights
        ->filter(fn ($item) => filled($item?->title) && filled($item?->slug))
        ->unique('id')
        ->take(3)
        ->values();
@endphp

<div class="bg-transparent">
    <section class="relative isolate overflow-hidden bg-brand-navy text-white">
        @if ($coverImage)
            <x-responsive-image
                :src="$coverImage"
                :alt="$insight->title"
                :widths="[480, 768, 960, 1280, 1600]"
                sizes="100vw"
                loading="eager"
                fetchpriority="high"
                class="absolute inset-0 z-0 h-full w-full object-cover"
                onerror="this.onerror=null;this.src='{{ asset('images/hero/hero-edulaw.jpg') }}';"
            />
        @else
            <div class="absolute inset-0 z-0 bg-linear-to-br from-brand-navy via-slate-900 to-brand-navy"></div>
        @endif

        <div class="absolute inset-0 z-0 bg-brand-navy/60"></div>
        <div class="absolute inset-0 z-0 bg-linear-to-b from-brand-navy/42 via-brand-navy/60 to-brand-navy/72"></div>
        <div class="absolute inset-0 z-0 bg-[radial-gradient(circle_at_center,rgba(255,255,255,0.10),transparent_48%)]"></div>
        <div class="absolute bottom-0 left-0 right-0 z-0 h-px bg-white/12"></div>

        <div class="insight-detail-hero relative z-10 mx-auto flex min-h-[360px] max-w-7xl flex-col items-center justify-center px-6 py-16 text-center sm:min-h-[400px] lg:min-h-[520px] lg:px-8 lg:py-24">
            <nav class="mb-7 flex flex-wrap items-center justify-center gap-2 text-xs font-bold text-white/70" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-white">
                    Beranda
                </a>
                <span class="text-white/36">/</span>
                <a href="{{ route('insights.index') }}" class="transition hover:text-white">
                    Editorial
                </a>
                <span class="text-white/36">/</span>
                <span class="text-white">
                    {{ $categoryName }}
                </span>
            </nav>

            <h1 class="max-w-6xl break-words text-balance text-3xl font-bold leading-[1.08] tracking-tight text-white sm:text-4xl md:text-5xl lg:text-6xl lg:leading-[1.04]">
                {{ $insight->title }}
            </h1>

            @if ($publicAuthors->isNotEmpty())
                <p class="article-byline" data-article-byline>
                    <span>Oleh</span>
                    @foreach ($publicAuthors as $author)
                        @php($separator = $loop->last ? '' : ($loop->remaining === 1 ? ($loop->count > 2 ? ', dan' : ' dan') : ','))
                        <span>
                            @if (in_array($author->id, $publicProfileIds, true))
                                <a href="{{ route('profiles.show', $author->slug) }}">{{ $author->name }}</a>{{ $separator }}
                            @else
                                <strong>{{ $author->name }}</strong>{{ $separator }}
                            @endif
                        </span>
                    @endforeach
                </p>
            @endif

            <div class="mt-7 flex flex-wrap items-center justify-center gap-x-4 gap-y-3 text-sm font-bold text-white/80">
                <span>{{ $publishedDate }}</span>

                <span class="hidden h-1 w-1 rounded-full bg-white/40 sm:block"></span>
                <span>{{ $readingTime($insight) }}</span>
            </div>
        </div>
    </section>

    <section class="border-b border-slate-200 bg-brand-paper/40 py-10 lg:py-16">
        <div class="mx-auto grid max-w-7xl gap-10 px-5 sm:px-6 lg:grid-cols-[minmax(0,780px)_minmax(280px,320px)] lg:items-start lg:justify-center lg:gap-10 lg:px-8 xl:gap-12">
            <article class="min-w-0 overflow-hidden">
                @if ($insight->excerpt)
                    <p class="article-lead">
                        {{ $insight->excerpt }}
                    </p>
                @endif

                @if ($insight->public_key_points !== [])
                    <section data-key-points class="mb-8 rounded-xl border border-slate-200 border-l-4 border-l-brand-amber bg-white p-5 sm:p-6" aria-labelledby="key-points-heading">
                        <h2 id="key-points-heading" class="text-lg font-bold text-brand-navy">Pokok Gagasan</h2>
                        <ul class="mt-3 list-disc space-y-2 pl-5 text-base leading-7 text-slate-700">
                            @foreach ($insight->public_key_points as $point)
                                <li>{{ $point }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <div class="article-content edulaw-readable insight-article-body prose prose-slate max-w-none
                    prose-headings:text-[#0f2a4a]
                    prose-h2:mt-10 prose-h2:mb-4 prose-h2:border-l-4 prose-h2:border-[#d99a21] prose-h2:pl-4 prose-h2:text-2xl prose-h2:font-bold
                    prose-h3:mt-8 prose-h3:mb-3 prose-h3:text-xl prose-h3:font-bold
                    prose-strong:text-[#0f2a4a]">
                    @if ($preparedArticle['html'])
                        {!! $preparedArticle['html'] !!}
                    @else
                        <p>{{ $description }}</p>
                    @endif
                </div>

                @if ($articleFootnotes->isNotEmpty())
                    <section class="insight-footnotes" aria-labelledby="insight-footnotes-heading">
                        <h2 id="insight-footnotes-heading">Sumber &amp; Rujukan</h2>

                        <ol>
                            @foreach ($articleFootnotes as $item)
                                <li id="fn-{{ $item['number'] }}">
                                    <span>{!! \App\Services\FootnoteHtml::clean($item['footnote']->content, true) !!}</span>
                                    <a
                                        href="#fnref-{{ $item['number'] }}"
                                        class="insight-footnote-backlink"
                                        aria-label="Kembali ke teks catatan kaki {{ $item['number'] }}"
                                    >↩</a>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                @if ($disclosure !== '')
                    <section class="article-note" aria-labelledby="article-disclosure-heading">
                        <h2 id="article-disclosure-heading">Pengungkapan Kepentingan</h2>
                        <p>{{ $disclosure }}</p>
                    </section>
                @endif

                <section class="article-note" aria-labelledby="article-citation-heading">
                    <h2 id="article-citation-heading">Cara Mengutip</h2>
                    <p id="article-citation">{{ $citation }}</p>
                    <button type="button" class="article-copy" data-copy-citation hidden>Salin sitasi</button>
                    <span class="sr-only" role="status" data-copy-status></span>
                </section>
            </article>

            <aside class="insight-sidebar grid w-full grid-cols-1 gap-5 self-start lg:sticky lg:top-24 lg:block lg:space-y-5" aria-label="Informasi artikel">
                <section class="w-full rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="article-about-heading">
                    <h2 id="article-about-heading" class="type-role-label text-xs font-bold uppercase tracking-[0.22em] text-brand-teal">Tentang Artikel</h2>

                    <p class="mt-4 text-sm">
                        <span class="font-bold text-slate-500">Jenis tulisan:</span>
                        <a href="{{ route('insights.index', ['jenis' => $insight->article_type?->value]) }}#insight-archive" class="font-bold text-brand-navy hover:underline">{{ $insight->display_type }}</a>
                    </p>
                    @if ($insight->legalFields->where('is_active', true)->isNotEmpty())
                        <div class="mt-3 text-sm">
                            <p class="font-bold text-slate-500">Bidang hukum:</p>
                            <div class="mt-1 flex flex-wrap gap-2">
                                @foreach ($insight->legalFields->where('is_active', true) as $field)
                                    <a href="{{ route('insights.index', ['bidang' => $field->slug]) }}#insight-archive" class="font-bold text-brand-navy hover:underline">{{ $field->name }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <div class="mt-2 border-t border-slate-100 pt-2">
                        <p class="text-sm font-bold text-slate-500">Penulis</p>

                        <div class="mt-3 flex items-center gap-3">
                            @if ($authorPhoto)
                                <img
                                    src="{{ $authorPhoto }}"
                                    alt="Foto profil {{ $authorName }}"
                                    class="h-12 w-12 shrink-0 rounded-xl object-cover ring-1 ring-slate-200"
                                    loading="lazy"
                                >
                            @else
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-navy text-sm font-bold text-white">
                                    {{ $authorInitials }}
                                </div>
                            @endif

                            <div class="min-w-0 break-words">
                                <h3 class="type-role-compact text-sm font-bold leading-snug text-brand-navy">
                                    @if ($authorProfileUrl)
                                        <a href="{{ $authorProfileUrl }}" class="underline-offset-4 hover:underline">
                                            {{ $authorName }}
                                        </a>
                                    @else
                                        {{ $authorName }}
                                    @endif
                                </h3>
                                <p class="mt-1 type-role-meta leading-5 text-slate-500">
                                    {{ $authorInstitution }}
                                </p>

                                @if ($additionalAuthorsCount > 0)
                                    <p class="mt-1 type-role-meta font-normal text-slate-400">
                                        dan {{ $additionalAuthorsCount }} penulis lainnya
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>

                <section class="w-full rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="insight-editorial-metadata-heading">
                    <h2 id="insight-editorial-metadata-heading" class="type-role-label text-xs font-bold uppercase tracking-[0.22em] text-brand-teal">Metadata Editorial</h2>
                    <dl class="mt-4 grid gap-4 text-sm">
                        @if ($editorName)
                            <div>
                                <dt class="font-bold text-slate-500">Disunting oleh</dt>
                                <dd class="mt-1 font-bold text-brand-navy">{{ $editorName }}</dd>
                            </div>
                        @endif
                        @if ($insight->published_at)
                            <div>
                                <dt class="font-bold text-slate-500">Tanggal terbit</dt>
                                <dd class="mt-1 font-bold text-brand-navy">{{ $publishedDate }}</dd>
                            </div>
                        @endif
                        @if ($updatedDate)
                            <div>
                                <dt class="font-bold text-slate-500">Terakhir diperbarui</dt>
                                <dd class="mt-1 font-bold text-brand-navy">{{ $updatedDate }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($insight->tags->isNotEmpty())
                        <div class="mt-5 border-t border-slate-100 pt-5">
                            <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-brand-navy/60">
                                Topik
                            </p>

                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($insight->tags as $tag)
                                    <a href="{{ route('insights.index', ['tag' => $tag->slug]) }}#insight-archive" rel="tag" class="edulaw-badge edulaw-badge-lg edulaw-badge-muted normal-case tracking-normal transition hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal">
                                        {{ $tag->name }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>

                @if ($articleHeadings->isNotEmpty())
                    <nav class="article-toc hidden w-full rounded-2xl border border-brand-amber/40 bg-[#f8f5ee] p-6 shadow-sm lg:block" aria-labelledby="article-toc-heading">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-amber/20 text-brand-navy" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none">
                                    <path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                </svg>
                            </span>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-[#a8660a]">Navigasi</p>
                                <h2 id="article-toc-heading" class="type-role-subheading mt-1 text-lg font-bold text-brand-navy">Daftar Isi</h2>
                            </div>
                        </div>

                        <ol class="mt-5 space-y-1 border-l border-brand-amber/50">
                            @foreach ($articleHeadings as $heading)
                                <li class="pl-4">
                                    <a
                                        href="#{{ $heading['id'] }}"
                                        class="block rounded-r-lg py-2 pr-2 text-sm font-bold leading-5 text-slate-600 transition hover:bg-white/80 hover:text-brand-navy"
                                    >
                                        {{ $heading['title'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    </nav>
                @endif

            </aside>
        </div>
    </section>

    <x-shared.cta-collaboration
        eyebrow="Kolaborasi Editorial"
        title="Punya topik hukum yang perlu dibahas lebih dalam?"
        body="Ajak Edulaw Project mengembangkan tulisan, diskusi, atau serial edukasi hukum yang relevan untuk pembaca Anda."
        :primary-url="route('collaboration.index')"
        primary-label="Ajukan Kolaborasi"
        :secondary-url="route('insights.index')"
        secondary-label="Lihat Editorial Lainnya"
    />

    @if ($displayRelatedInsights->isNotEmpty())
        <section class="border-t border-slate-200 bg-white py-14 lg:py-16" aria-labelledby="related-editorials-heading">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#a8660a]">
                            Baca Juga
                        </p>

                        <h2 id="related-editorials-heading" class="mt-3 border-l-4 border-brand-amber pl-4 text-3xl font-bold tracking-tight text-brand-navy sm:text-4xl">
                            Editorial Terkait
                        </h2>
                        <p class="mt-4 max-w-2xl text-sm leading-6 text-slate-500 sm:text-base">
                            Lanjutkan membaca perspektif dan analisis hukum yang masih berkaitan dengan topik ini.
                        </p>
                    </div>

                    <a
                        href="{{ route('insights.index') }}"
                        class="inline-flex w-fit items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-brand-navy shadow-sm transition hover:border-brand-amber hover:bg-[#f8f5ee]"
                    >
                        Lihat Semua Editorial
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                </div>

                <div class="mt-10 grid items-stretch gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($displayRelatedInsights as $item)
                        <article class="group flex h-full min-h-[25rem] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-1 hover:border-brand-amber/60 hover:shadow-lg hover:shadow-slate-900/10">
                            <a href="{{ route('insights.show', $item->slug) }}" class="relative block aspect-[16/10] shrink-0 overflow-hidden bg-slate-100">
                                <x-responsive-image
                                    :src="$item->cover_image_url"
                                    alt="{{ $item->title }}"
                                    class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105"
                                    loading="lazy"
                                    :widths="[320, 480, 640, 960]"
                                    sizes="(min-width: 1024px) 400px, (min-width: 768px) 50vw, 100vw"
                                    onerror="this.onerror=null;this.src='{{ asset('images/hero/hero-edulaw.jpg') }}';"
                                />
                            </a>

                            <div class="flex flex-1 flex-col p-5 sm:p-6">
                                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#a8660a]">
                                    {{ $item->display_type }}
                                </p>

                                <h3 class="type-role-compact mt-3  min-h-[2.75rem] text-base font-bold leading-snug text-brand-navy">
                                    <a href="{{ route('insights.show', $item->slug) }}">
                                        {{ $item->title }}
                                    </a>
                                </h3>

                                @if ($item->excerpt)
                                    <p class="mt-3  text-sm leading-relaxed text-slate-500">
                                        {{ $item->excerpt }}
                                    </p>
                                @endif

                                <div class="mt-auto flex items-center gap-1.5 border-t border-slate-100 pt-5 type-role-meta font-normal text-slate-400">
                                    <time datetime="{{ optional($item->published_at)?->toDateString() }}">
                                        {{ $item->published_at?->locale('id')?->translatedFormat('d F Y') }}
                                    </time>
                                    <span class="mx-1">&middot;</span>
                                    {{ $readingTime($item) }}
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>
@endsection
