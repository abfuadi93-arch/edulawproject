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
    @vite('resources/css/article.css')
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

    (() => {
        const button = document.querySelector('[data-copy-link]');
        if (! button || ! navigator.clipboard) return;
        const label = button.querySelector('span');
        button.hidden = false;
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copyLink);
                label.textContent = 'Tautan tersalin';
            } catch {
                label.textContent = 'Gagal menyalin';
            }
            setTimeout(() => { label.textContent = 'Salin tautan'; }, 2500);
        });
    })();

    (() => {
        const button = document.querySelector('[data-print]');
        if (! button) return;
        button.hidden = false;
        button.addEventListener('click', () => print());
    })();

    (() => {
        const bar = document.querySelector('[data-reading-progress]');
        const body = document.querySelector('.insight-article-body');
        if (! bar || ! body) return;
        let waiting = false;
        const draw = () => {
            waiting = false;
            const box = body.getBoundingClientRect();
            const progress = (innerHeight - box.top) / box.height;
            bar.style.transform = `scaleX(${box.top > 0 && scrollY < 1 ? 0 : Math.min(1, Math.max(0, progress))})`;
        };
        const queue = () => { if (! waiting) { waiting = true; requestAnimationFrame(draw); } };
        addEventListener('scroll', queue, { passive: true });
        addEventListener('resize', queue);
        draw();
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
        ->values();
    $articleParts = $displayRelatedInsights->isNotEmpty()
        ? \App\Support\ArticleContent::splitForReadAlso((string) $preparedArticle['html'])
        : null;
    $readAlso = $articleParts ? $displayRelatedInsights->shift() : null;
    $displayRelatedInsights = $displayRelatedInsights->take(3)->values();
    $shareUrl = route('insights.show', $insight->slug);
@endphp

<div class="bg-transparent">
    <div class="article-progress" data-reading-progress aria-hidden="true"></div>
    <section class="article-page">
        <div class="section-shell">
            <header>
                <nav class="article-crumbs" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Beranda</a>
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('insights.index') }}">Editorial</a>
                    @if ($categoryName !== 'Editorial')
                        <span aria-hidden="true">/</span>
                        <span>{{ $categoryName }}</span>
                    @endif
                </nav>

                <h1>{{ $insight->title }}</h1>

                @if ($insight->excerpt)
                    <p class="article-dek">{{ $insight->excerpt }}</p>
                @endif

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

                <p class="article-dates"><span>{{ $publishedDate }}</span> · <span>{{ $readingTime($insight) }}</span></p>

                <div class="article-share" role="group" aria-label="Bagikan atau cetak tulisan">
                    <a href="https://wa.me/?text={{ rawurlencode($insight->title.' '.$shareUrl) }}" target="_blank" rel="noopener noreferrer">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11.6a8 8 0 0 1-11.8 7L4 20l1.4-4.1A8 8 0 1 1 20 11.6Z"/></svg>
                        WhatsApp
                    </a>
                    <button type="button" data-copy-link="{{ $shareUrl }}" hidden>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>
                        <span role="status">Salin tautan</span>
                    </button>
                    <button type="button" data-print hidden>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 9V4h10v5M7 17H4v-7h16v7h-3M7 14h10v6H7z"/></svg>
                        Cetak / PDF
                    </button>
                </div>
            </header>

            <div class="article-grid">
            <article class="min-w-0">
                @if ($coverImage)
                    <div class="article-cover">
                        <x-responsive-image
                            :src="$coverImage"
                            :alt="$insight->title"
                            :widths="[480, 768, 960, 1280]"
                            sizes="(min-width: 1024px) 720px, 100vw"
                            loading="eager"
                            fetchpriority="high"
                            class="absolute inset-0 h-full w-full object-cover"
                            onerror="this.onerror=null;this.src='{{ asset('images/hero/hero-edulaw.jpg') }}';"
                        />
                    </div>
                @endif

                @if ($insight->public_key_points !== [])
                    <section data-key-points class="article-points" aria-labelledby="key-points-heading">
                        <h2 id="key-points-heading">Pokok Gagasan</h2>
                        <ul>
                            @foreach ($insight->public_key_points as $point)
                                <li>{{ $point }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <div class="article-content edulaw-readable insight-article-body prose prose-slate max-w-none">
                    @if ($readAlso)
                        {!! $articleParts[0] !!}
                        <aside class="article-also" aria-label="Baca juga" data-read-also>
                            <span>Baca juga</span>
                            <a href="{{ route('insights.show', $readAlso->slug) }}">{{ $readAlso->title }}</a>
                        </aside>
                        {!! $articleParts[1] !!}
                    @elseif ($preparedArticle['html'])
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

            <aside class="insight-sidebar article-aside" aria-label="Informasi artikel">
                @if ($articleHeadings->isNotEmpty())
                    <nav class="article-toc" aria-labelledby="article-toc-heading">
                        <h2 id="article-toc-heading">Daftar Isi</h2>
                        <ol>
                            @foreach ($articleHeadings as $heading)
                                <li><a href="#{{ $heading['id'] }}">{{ $heading['title'] }}</a></li>
                            @endforeach
                        </ol>
                    </nav>
                @endif

                <section aria-labelledby="article-about-heading">
                    <h2 id="article-about-heading">Tentang Artikel</h2>

                    <div class="article-writers">
                        @forelse ($publicAuthors as $author)
                            <div class="article-writer">
                                @if ($author->photo_url)
                                    <x-responsive-image :src="$author->photo_url" :alt="'Foto profil '.$author->name" loading="lazy" :widths="[96, 160, 240]" sizes="80px" />
                                @else
                                    <span class="article-initials" aria-hidden="true">{{ \Illuminate\Support\Str::of($author->name)->explode(' ')->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('') }}</span>
                                @endif
                                <div>
                                    <strong>
                                        @if (in_array($author->id, $publicProfileIds, true))
                                            <a href="{{ route('profiles.show', $author->slug) }}">{{ $author->name }}</a>
                                        @else
                                            {{ $author->name }}
                                        @endif
                                    </strong>
                                    <span>{{ collect([$author->position, $author->institution])->filter()->join(' · ') ?: 'Edulaw Project' }}</span>
                                </div>
                            </div>
                        @empty
                            <p>Penulis tidak tercantum</p>
                        @endforelse
                    </div>

                    <dl class="article-facts">
                        <div>
                            <dt>Jenis tulisan</dt>
                            <dd><a href="{{ route('insights.index', ['jenis' => $insight->article_type?->value]) }}#insight-archive">{{ $insight->display_type }}</a></dd>
                        </div>
                        @if ($insight->legalFields->where('is_active', true)->isNotEmpty())
                            <div>
                                <dt>Bidang hukum</dt>
                                <dd>@foreach ($insight->legalFields->where('is_active', true) as $field)<a href="{{ route('insights.index', ['bidang' => $field->slug]) }}#insight-archive">{{ $field->name }}</a>@endforeach</dd>
                            </div>
                        @endif
                        @if ($editorName)
                            <div><dt>Disunting oleh</dt><dd>{{ $editorName }}</dd></div>
                        @endif
                        @if ($insight->published_at)
                            <div><dt>Terbit</dt><dd>{{ $publishedDate }}</dd></div>
                        @endif
                        @if ($updatedDate)
                            <div><dt>Diperbarui</dt><dd>{{ $updatedDate }}</dd></div>
                        @endif
                        @if ($insight->tags->isNotEmpty())
                            <div>
                                <dt>Topik</dt>
                                <dd>@foreach ($insight->tags as $tag)<a href="{{ route('insights.index', ['tag' => $tag->slug]) }}#insight-archive" rel="tag">{{ $tag->name }}</a>@endforeach</dd>
                            </div>
                        @endif
                    </dl>
                </section>
            </aside>
            </div>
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
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#a8660a]">
                            Baca Juga
                        </p>

                        <h2 id="related-editorials-heading" class="mt-3 border-l-4 border-brand-amber pl-4 text-3xl font-bold tracking-tight text-brand-navy sm:text-4xl">
                            Editorial Terkait
                        </h2>
                        <p class="mt-4 max-w-2xl text-sm leading-normal text-slate-500 sm:text-base">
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
                                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#a8660a]">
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
