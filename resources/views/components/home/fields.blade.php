@props(['fields' => collect()])

{{-- Tanpa JavaScript, setiap tab tetap berupa tautan ke arsip bidangnya. --}}
<section id="topik-editorial" class="home-fields scroll-mt-20" aria-label="Tulisan menurut bidang hukum" data-home-fields>
    <div class="section-shell">
        <div class="home-tabs" data-home-tabs>
            @foreach ($fields as $field)
                <a href="{{ $field['url'] }}" id="tab-{{ $field['slug'] }}" @class(['is-active' => $loop->first]) data-home-tab="panel-{{ $field['slug'] }}">{{ $field['name'] }}</a>
            @endforeach
        </div>

        @foreach ($fields as $field)
            <div id="panel-{{ $field['slug'] }}" class="home-panel" data-home-panel @if (! $loop->first) hidden @endif>
                @foreach ($field['items'] as $insight)
                    <article>
                        <a href="{{ route('insights.show', $insight->slug) }}">
                            <div class="home-photo">
                                <x-home.media-fallback kind="editorial" />
                                @if ($insight->cover_image_url)
                                    <x-responsive-image :src="$insight->cover_image_url" alt="" :widths="[240, 320, 480, 640]" sizes="(min-width: 1280px) 380px, (min-width: 768px) 32vw, 104px" width="480" height="360" onerror="this.remove()" />
                                @endif
                            </div>
                            <div class="min-w-0">
                                <h3>{{ typo($insight->title) }}</h3>
                                <p class="home-byline">{{ $insight->display_author }}@if ($insight->published_at) · <span class="nobr">{{ $insight->published_at->locale('id')->translatedFormat('j F Y') }}</span>@endif</p>
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>
        @endforeach
    </div>
</section>

@push('scripts')
<script>
    (() => {
        const list = document.querySelector('[data-home-tabs]');
        if (! list) return;
        const tabs = [...list.querySelectorAll('[data-home-tab]')];
        list.setAttribute('role', 'tablist');
        list.setAttribute('aria-label', 'Bidang hukum');
        const show = (tab, focus) => {
            tabs.forEach((item) => {
                const active = item === tab;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-selected', active);
                item.tabIndex = active ? 0 : -1;
                document.getElementById(item.dataset.homeTab).hidden = ! active;
            });
            if (focus) tab.focus();
        };
        tabs.forEach((tab, index) => {
            const panel = document.getElementById(tab.dataset.homeTab);
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-controls', panel.id);
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', tab.id);
            tab.addEventListener('click', (event) => {
                if (event.metaKey || event.ctrlKey || event.shiftKey) return;
                event.preventDefault();
                show(tab);
            });
            tab.addEventListener('keydown', (event) => {
                const target = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1 }[event.key];
                if (event.key === ' ') { event.preventDefault(); show(tab); }
                if (target === undefined) return;
                event.preventDefault();
                show(tabs[(target + tabs.length) % tabs.length], true);
            });
        });
        show(tabs[0]);
    })();
</script>
@endpush
