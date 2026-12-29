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

    if (navigator.clipboard) document.querySelectorAll('[data-copy-link]').forEach((button) => {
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
    });

    (() => {
        const menus = [...document.querySelectorAll('[data-popover]')];
        const close = (except) => menus.forEach((menu) => { if (menu !== except) menu.open = false; });
        document.addEventListener('click', (event) => close(event.target.closest('[data-popover]')));
        document.addEventListener('keydown', (event) => {
            const open = menus.find((menu) => menu.open);
            if (event.key !== 'Escape' || ! open) return;
            close();
            open.querySelector('summary').focus();
        });
    })();

    (() => {
        const control = document.querySelector('[data-text-size]');
        const page = document.querySelector('.article-page');
        if (! control || ! page) return;
        const buttons = [...control.querySelectorAll('[data-size]')];
        const apply = (size) => {
            if (! buttons.some((button) => button.dataset.size === size)) return;
            page.dataset.size = size;
            buttons.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.size === size)));
        };
        control.hidden = false;
        try { apply(localStorage.getItem('edulaw-ukuran-huruf')); } catch {}
        buttons.forEach((button) => button.addEventListener('click', () => {
            apply(button.dataset.size);
            try { localStorage.setItem('edulaw-ukuran-huruf', button.dataset.size); } catch {}
        }));
    })();

    (() => {
        const button = document.querySelector('[data-listen]');
        const body = document.querySelector('.insight-article-body');
        const speech = window.speechSynthesis;
        if (! button || ! body || ! speech) return;
        const label = button.querySelector('span');
        const note = document.querySelector('[data-listen-note]');
        const HINT = 'Tidak terdengar? Matikan mode senyap dan naikkan volume media.';
        const FAILED = 'Suara tidak dapat diputar di perangkat ini. Coba peramban lain, atau pasang suara bahasa Indonesia di pengaturan ponsel.';
        // Ucapan disimpan di sini agar tidak dibuang peramban sebelum selesai dibacakan.
        let voice = null, parts = [], position = 0, run = 0, playing = false, current = null, timer = 0, plain = false;

        // iPhone membisukan pembacaan saat mode senyap, tetapi tidak membisukan pemutar media.
        // Rekaman hening yang diputar berulang membuka jalur media itu selama artikel dibacakan.
        const isIos = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        let silence = null;
        const openMediaChannel = () => {
            if (! isIos) return;
            if (! silence) {
                const samples = 8000;
                const wav = new DataView(new ArrayBuffer(44 + samples));
                const text = (offset, value) => [...value].forEach((char, index) => wav.setUint8(offset + index, char.charCodeAt(0)));
                text(0, 'RIFF'); wav.setUint32(4, 36 + samples, true); text(8, 'WAVEfmt ');
                wav.setUint32(16, 16, true); wav.setUint16(20, 1, true); wav.setUint16(22, 1, true);
                wav.setUint32(24, 8000, true); wav.setUint32(28, 8000, true); wav.setUint16(32, 1, true); wav.setUint16(34, 8, true);
                text(36, 'data'); wav.setUint32(40, samples, true);
                for (let index = 0; index < samples; index++) wav.setUint8(44 + index, 128);
                silence = new Audio(URL.createObjectURL(new Blob([wav], { type: 'audio/wav' })));
                silence.loop = true;
            }
            silence.play().catch(() => {});
        };

        // Tombol hanya muncul bila perangkat punya suara bahasa Indonesia.
        const findVoice = () => {
            voice = speech.getVoices().find((item) => /^(id|in)([-_]|$)/i.test(item.lang)) ?? null;
            button.hidden = ! voice;
        };
        const collect = () => [document.querySelector('.article-page h1'), ...body.querySelectorAll('p, li, h2, h3, h4')]
            .filter((block) => ! block.querySelector('p, li') && ! block.closest('.article-also'))
            .flatMap((block) => {
                const copy = block.cloneNode(true);
                copy.querySelectorAll('sup').forEach((note) => note.remove());
                const text = copy.textContent.replace(/\s+/g, ' ').trim();
                return text.split(/(?<=[.!?]["”’)]?)\s+(?=["“(]?[A-Z])/)
                    .flatMap((sentence) => sentence.match(/.{1,220}(?:\s|$)/g) ?? [])
                    .map((words) => ({ block, words: words.trim() }));
            });
        const mark = (block) => {
            document.querySelector('[data-speaking]')?.removeAttribute('data-speaking');
            block?.setAttribute('data-speaking', '');
        };
        const setPlaying = (value) => {
            playing = value;
            if (! playing) silence?.pause();
            const text = playing ? 'Jeda' : (position ? 'Lanjutkan' : 'Dengarkan');
            label.textContent = text;
            button.setAttribute('aria-label', text);
            button.classList.toggle('is-active', playing);
        };
        const next = (turn) => {
            if (turn !== run || ! playing) return;
            if (position >= parts.length) { position = 0; mark(); show(''); setPlaying(false); return; }
            const { block, words } = parts[position];
            const utterance = current = new SpeechSynthesisUtterance(words);
            let started = false;
            if (! plain) utterance.voice = voice;
            utterance.lang = voice.lang.replace('_', '-').replace(/^in\b/i, 'id');
            const begin = () => { started = true; clearTimeout(timer); };
            const fail = () => {
                if (turn !== run || started) return;
                clearTimeout(timer);
                speech.cancel();
                if (plain) { stop(); show(FAILED); return; }
                // Sebagian ponsel menolak suara yang dipilih; ulangi dengan suara bawaannya.
                plain = true;
                run++;
                setTimeout(() => next(run), 250);
            };
            utterance.onstart = utterance.onboundary = begin;
            utterance.onend = () => {
                if (turn !== run) return;
                begin();
                position++;
                next(turn);
            };
            utterance.onerror = () => { if (turn === run) started ? stop() : fail(); };
            mark(block);
            clearTimeout(timer);
            timer = setTimeout(fail, 4000);
            speech.speak(utterance);
            speech.resume?.();
        };
        const show = (text) => { if (note) { note.textContent = text; note.hidden = ! text; } };
        const stop = () => { run++; clearTimeout(timer); speech.cancel(); mark(); show(''); setPlaying(false); };

        button.addEventListener('click', () => {
            if (playing) return stop();
            if (! parts.length) parts = collect();
            // Membatalkan antrean kosong membuat ucapan pertama hilang di sebagian ponsel.
            if (speech.speaking || speech.pending) speech.cancel();
            // iPhone: perlakukan sebagai pemutaran media, bukan bunyi notifikasi.
            try { if (navigator.audioSession) navigator.audioSession.type = 'playback'; } catch {}
            openMediaChannel();
            if (matchMedia('(pointer: coarse)').matches) show(HINT);
            setPlaying(true);
            next(++run);
        });
        addEventListener('pagehide', stop);
        findVoice();
        speech.addEventListener?.('voiceschanged', findVoice);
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
    $publishedDate = $insight->published_at?->locale('id')?->translatedFormat('j F Y') ?? 'Belum dijadwalkan';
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
    $updatedDate = $insight->publicRevisionDate()?->locale('id')->translatedFormat('j F Y');
    $publicAuthors = $insight->authors
        ->filter(fn ($author) => $author->is_active !== false && filled($author->name))
        ->sortBy(fn ($author) => $author->pivot?->author_order ?? 999)
        ->values();
    $publicProfileIds = \App\Models\Author::query()->publicProfile()->whereKey($publicAuthors->modelKeys())->pluck('id')->all();
    $citation = \App\Support\ArticleCitation::make($insight, $publicAuthors->pluck('name'));
    $articleFields = $insight->legalFields->where('is_active', true)->values();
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
        <header class="article-hero{{ $coverImage ? '' : ' article-hero-plain' }}">
            @if ($coverImage)
                <x-responsive-image
                    :src="$coverImage"
                    :alt="$insight->title"
                    :widths="[640, 960, 1280, 1600]"
                    sizes="100vw"
                    loading="eager"
                    fetchpriority="high"
                    class="article-hero-image"
                    onerror="this.onerror=null;this.src='{{ asset('images/hero/hero-edulaw.jpg') }}';"
                />
            @endif
            <div class="section-shell article-hero-inner">
                <nav class="article-crumbs" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Beranda</a>
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('insights.index') }}">Editorial</a>
                    @if ($categoryName !== 'Editorial')
                        <span aria-hidden="true">/</span>
                        <span>{{ $categoryName }}</span>
                    @endif
                </nav>

                <div class="article-hero-text">
                    <p class="article-hero-field">
                        @forelse ($articleFields as $field)
                            <a href="{{ route('insights.index', ['bidang' => $field->slug]) }}#insight-archive">{{ $field->name }}</a>
                        @empty
                            <span>{{ $categoryName }}</span>
                        @endforelse
                    </p>
                    <h1>{{ typo($insight->title) }}</h1>
                    @if ($insight->excerpt)
                        <p class="article-dek">{{ typo($insight->excerpt) }}</p>
                    @endif
                    <p class="article-dates"><time @if ($insight->published_at) datetime="{{ $insight->published_at->toDateString() }}" @endif>{{ $publishedDate }}</time> · <span>{{ $readingTime($insight) }}</span></p>
                </div>
            </div>
        </header>

        <div class="section-shell">
            <article class="article-main">
                <x-insight.tools :title="$insight->title" :url="$shareUrl" />

                @if ($publicAuthors->isNotEmpty())
                    <p class="article-byline" data-article-byline>
                        <span>Ditulis oleh</span>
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

                @if ($articleHeadings->count() > 1)
                    <details class="article-toc">
                        <summary id="article-toc-heading">Daftar Isi <span>{{ $articleHeadings->count() }} bagian</span></summary>
                        <nav aria-labelledby="article-toc-heading">
                            <ol>
                                @foreach ($articleHeadings as $heading)
                                    <li><a href="#{{ $heading['id'] }}">{{ $heading['title'] }}</a></li>
                                @endforeach
                            </ol>
                        </nav>
                    </details>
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
                        {!! \App\Support\Typography::html($articleParts[0]) !!}
                        <aside class="article-also" aria-label="Baca juga" data-read-also>
                            <span>Baca juga</span>
                            <a href="{{ route('insights.show', $readAlso->slug) }}">{{ typo($readAlso->title) }}</a>
                        </aside>
                        {!! \App\Support\Typography::html($articleParts[1]) !!}
                    @elseif ($preparedArticle['html'])
                        {!! \App\Support\Typography::html($preparedArticle['html']) !!}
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

                <section class="article-note" aria-labelledby="article-citation-heading">
                    <h2 id="article-citation-heading">Cara Mengutip</h2>
                    <p id="article-citation">{{ $citation }}</p>
                    <button type="button" class="article-copy" data-copy-citation hidden>Salin sitasi</button>
                    <span class="sr-only" role="status" data-copy-status></span>
                </section>

                <div class="article-side">
                    <div class="article-side-inner">
                        @if ($publicAuthors->isNotEmpty())
                            <section class="article-writers" aria-label="Tentang penulis">
                                @foreach ($publicAuthors as $author)
                                    @php($bio = \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(strip_tags((string) $author->bio)), 280, '…', true))
                                    <div class="article-writer">
                                        @if ($author->photo_url)
                                            <x-responsive-image :src="$author->photo_url" :alt="'Foto profil '.$author->name" loading="lazy" :widths="[96, 160, 240]" sizes="80px" />
                                        @else
                                            <span class="article-initials" aria-hidden="true">{{ \Illuminate\Support\Str::of($author->name)->explode(' ')->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('') }}</span>
                                        @endif
                                        <div>
                                            <h2>
                                                @if (in_array($author->id, $publicProfileIds, true))
                                                    <a href="{{ route('profiles.show', $author->slug) }}">{{ $author->name }}</a>
                                                @else
                                                    {{ $author->name }}
                                                @endif
                                            </h2>
                                            <p class="article-writer-role">{{ collect([$author->position, $author->institution])->filter()->join(' · ') ?: 'Edulaw Project' }}</p>
                                            @if ($bio !== '' && in_array($author->id, $publicProfileIds, true))<p>{{ $bio }}</p>@endif
                                        </div>
                                    </div>
                                @endforeach
                            </section>
                        @endif

                        <section class="article-about" aria-labelledby="article-about-heading">
                            <h2 id="article-about-heading">Tentang Artikel</h2>
                            <dl class="article-facts">
                                <div>
                                    <dt>Jenis tulisan</dt>
                                    <dd><a href="{{ route('insights.index', ['jenis' => $insight->article_type?->value]) }}#insight-archive">{{ $insight->display_type }}</a></dd>
                                </div>
                                @if ($articleFields->isNotEmpty())
                                    <div>
                                        <dt>Bidang hukum</dt>
                                        <dd>@foreach ($articleFields as $field)<a href="{{ route('insights.index', ['bidang' => $field->slug]) }}#insight-archive">{{ $field->name }}</a>@endforeach</dd>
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
                    </div>
                </div>
            </article>
        </div>
    </section>

    @php($authorInsights = $authorInsights ?? collect())
    @if ($authorInsights->isNotEmpty() || $displayRelatedInsights->isNotEmpty())
        <section class="journal j-section article-next" aria-label="Bacaan berikutnya">
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <div class="article-next-grid">
                    @if ($displayRelatedInsights->isNotEmpty())
                        <section aria-labelledby="related-editorials-heading">
                            <x-shared.ruled-heading id="related-editorials-heading" :url="route('insights.index')" link="Semua Editorial">Editorial Terkait</x-shared.ruled-heading>
                            @foreach ($displayRelatedInsights as $item)
                                <x-insight.entry :article="$item" photo />
                            @endforeach
                        </section>
                    @endif
                    @if ($authorInsights->isNotEmpty())
                        <section aria-labelledby="author-editorials-heading">
                            <x-shared.ruled-heading id="author-editorials-heading">{{ $publicAuthors->count() === 1 ? 'Tulisan lain '.$publicAuthors->first()->name : 'Tulisan lain para penulis' }}</x-shared.ruled-heading>
                            @foreach ($authorInsights as $item)
                                <x-insight.entry :article="$item" :text="false" />
                            @endforeach
                        </section>
                    @endif
                </div>
            </div>
        </section>
    @endif
</div>
@endsection
