@props(['hero' => null, 'slides' => collect(), 'pickIds' => [], 'latest' => collect()])

@php
    $slogan = trim((string) ($hero?->title ?? 'Hukum yang Mencerahkan, Pengetahuan yang Berdampak.'));
@endphp

<section class="home-hero" aria-labelledby="home-slogan">
    <div class="section-shell home-strip">
        <h1 id="home-slogan">{{ $slogan }}</h1>
        <p>{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') }}</p>
    </div>

    @if ($slides->isNotEmpty())
        <div class="home-slider" role="group" aria-roledescription="carousel" aria-label="Tulisan dan kegiatan pilihan" data-home-slider>
            <div class="home-slides" data-slides>
                @foreach ($slides as $slide)
                    @php
                        $insight = $slide instanceof \App\Models\Insight ? $slide : null;
                        $title = $insight ? $insight->title : $slide['title'];
                        $image = $insight ? $insight->cover_image_url : asset($slide['image']);
                    @endphp
                    <article @class(['home-slide', 'is-photo' => ! $insight, 'is-current' => $loop->first]) role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} dari {{ $loop->count }}" data-home-lead>
                        @if ($image)
                            <x-responsive-image :src="$image" :alt="$insight ? 'Sampul '.$title : $slide['alt']" :widths="[480, 640, 960, 1280, 1600]" sizes="(min-width: 1280px) 1216px, 94vw" :fetchpriority="$loop->first ? 'high' : 'auto'" :loading="$loop->first ? 'eager' : 'lazy'" :style="$insight ? null : 'object-position: '.$slide['position']" onerror="this.remove()" />
                        @endif
                        <div class="home-slide-text">
                            <p class="home-hero-label">{{ $insight ? (in_array($insight->id, $pickIds, true) ? 'Pilihan Editor' : ($loop->first ? 'Tulisan utama' : 'Tulisan terbaru')) : $slide['label'] }}</p>
                            <h2><a href="{{ $insight ? route('insights.show', $insight->slug) : route($slide['route']) }}">{{ typo($title) }}</a></h2>
                            @if ($insight)
                                <p class="home-byline"><strong>{{ $insight->display_author }}</strong>@if ($insight->published_at) · <span class="nobr">{{ $insight->published_at->locale('id')->translatedFormat('j F Y') }}</span>@endif@if ($insight->reading_time) · <span class="nobr">{{ $insight->article_format ? $insight->article_format->label().' · ' : '' }}{{ $insight->reading_time }} menit baca</span>@elseif ($insight->article_format) · {{ $insight->article_format->label() }}@endif</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            @if ($slides->count() > 1)
                <div class="home-slider-controls" data-slider-controls hidden>
                    <button type="button" data-prev aria-label="Slide sebelumnya"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button>
                    <div class="home-slider-dots">
                        @foreach ($slides as $slide)
                            <button type="button" data-dot aria-label="Slide {{ $loop->iteration }}" @if ($loop->first) aria-current="true" @endif></button>
                        @endforeach
                    </div>
                    <button type="button" data-next aria-label="Slide berikutnya"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>
                    <button type="button" data-pause aria-label="Hentikan pergantian otomatis"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path data-icon-pause d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/><path data-icon-play d="M8 5v14l11-7z" hidden/></svg></button>
                </div>
            @endif
        </div>
    @endif
</section>

@if ($slides->count() > 1)
    @push('scripts')
    <script>
        (() => {
            const slider = document.querySelector('[data-home-slider]');
            const track = slider?.querySelector('[data-slides]');
            if (! track) return;
            const real = [...track.children];
            const count = real.length;
            const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
            const dots = [...slider.querySelectorAll('[data-dot]')];
            const pause = slider.querySelector('[data-pause]');

            // Salinan di kedua ujung membuat slide tetangga selalu terlihat dan geserannya tidak pernah buntu.
            const copy = (slide) => {
                const clone = slide.cloneNode(true);
                clone.classList.remove('is-current');
                clone.setAttribute('aria-hidden', 'true');
                clone.removeAttribute('data-home-lead');
                clone.inert = true;
                return clone;
            };
            track.prepend(...real.slice(-2).map(copy));
            track.append(...real.slice(0, 2).map(copy));
            const slides = [...track.children];
            const lead = Math.min(2, count);
            let index = lead, timer = 0, stopped = calm;

            const left = (position) => slides[position].offsetLeft - (track.clientWidth - slides[position].offsetWidth) / 2;
            const paint = () => {
                const current = ((index - lead) % count + count) % count;
                slides.forEach((slide, position) => slide.classList.toggle('is-current', ((position - lead) % count + count) % count === current));
                real.forEach((slide, position) => { slide.inert = position !== current; });
                dots.forEach((dot, position) => position === current ? dot.setAttribute('aria-current', 'true') : dot.removeAttribute('aria-current'));
            };
            const jump = (position) => { track.style.scrollSnapType = 'none'; track.scrollTo({ left: left(position), behavior: 'instant' }); index = position; paint(); requestAnimationFrame(() => { track.style.scrollSnapType = ''; }); };
            const go = (position) => track.scrollTo({ left: left(position), behavior: calm ? 'instant' : 'smooth' });
            const settle = () => {
                const middle = track.scrollLeft + track.clientWidth / 2;
                const distance = (slide) => Math.abs(slide.offsetLeft + slide.offsetWidth / 2 - middle);
                index = slides.reduce((best, slide, position) => distance(slide) < distance(slides[best]) ? position : best, 0);
                if (index < lead) return jump(index + count);
                if (index >= lead + count) return jump(index - count);
                paint();
            };
            const play = () => {
                clearInterval(timer);
                if (! stopped && ! document.hidden) timer = setInterval(() => go(index + 1), 7000);
            };
            const setStopped = (value) => {
                stopped = value;
                pause.setAttribute('aria-label', stopped ? 'Lanjutkan pergantian otomatis' : 'Hentikan pergantian otomatis');
                pause.querySelector('[data-icon-pause]').toggleAttribute('hidden', stopped);
                pause.querySelector('[data-icon-play]').toggleAttribute('hidden', ! stopped);
                play();
            };

            let waiting = 0;
            track.addEventListener('scroll', () => { clearTimeout(waiting); waiting = setTimeout(settle, 120); }, { passive: true });
            // Slide di tepi digeser ke tengah lebih dulu, bukan langsung dibuka.
            track.addEventListener('click', (event) => {
                const bounds = track.getBoundingClientRect();
                const at = event.clientX - bounds.left;
                const width = slides[index].offsetWidth;
                const edge = (bounds.width - width) / 2;
                if (event.detail === 0 || (at >= edge && at <= edge + width)) return;
                event.preventDefault();
                go(index + (at < edge ? -1 : 1));
                play();
            });
            slider.querySelector('[data-prev]').addEventListener('click', () => { go(index - 1); play(); });
            slider.querySelector('[data-next]').addEventListener('click', () => { go(index + 1); play(); });
            dots.forEach((dot, position) => dot.addEventListener('click', () => { go(lead + position); play(); }));
            pause.addEventListener('click', () => setStopped(! stopped));
            for (const name of ['pointerenter', 'focusin']) slider.addEventListener(name, () => clearInterval(timer));
            for (const name of ['pointerleave', 'focusout']) slider.addEventListener(name, play);
            document.addEventListener('visibilitychange', play);
            new ResizeObserver(() => jump(index)).observe(track);
            slider.querySelector('[data-slider-controls]').hidden = false;
            slider.classList.add('is-ready');
            jump(lead);
            setStopped(calm);
        })();
    </script>
    @endpush
@endif

<section id="artikel-terbaru" class="home-opening scroll-mt-20" aria-label="Tulisan terbaru">
    <div class="section-shell">
        @if ($latest->isNotEmpty())
            <h2 class="home-heading">Terbaru <a href="{{ route('insights.index') }}">Semua Editorial →</a></h2>
            <div class="home-latest">
                @foreach ($latest as $insight)
                    <article class="home-item" data-home-insight>
                        <a href="{{ route('insights.show', $insight->slug) }}">
                            <div class="min-w-0">
                                <h3>{{ typo($insight->title) }}</h3>
                                <p class="home-byline"><strong>{{ $insight->display_author }}</strong>@if ($insight->published_at) · <span class="nobr">{{ $insight->published_at->locale('id')->translatedFormat('j F Y') }}</span>@endif</p>
                                @if ($insight->excerpt)<p class="home-item-text">{{ typo($insight->excerpt) }}</p>@endif
                            </div>
                            <div class="home-photo">
                                <x-home.media-fallback kind="editorial" />
                                @if ($insight->cover_image_url)
                                    <x-responsive-image :src="$insight->cover_image_url" alt="" :widths="[240, 320, 480, 640, 960]" sizes="(min-width: 1024px) 380px, (min-width: 640px) 200px, 104px" width="480" height="360" onerror="this.remove()" />
                                @endif
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>
        @elseif ($slides->whereInstanceOf(\App\Models\Insight::class)->isEmpty())
            <div class="home-empty-state my-8">
                <p class="text-sm leading-normal text-slate-600">Editorial terbaru sedang disiapkan.</p>
                <a href="{{ route('insights.index') }}" class="home-more">Semua Editorial →</a>
            </div>
        @endif
    </div>
</section>
