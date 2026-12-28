@props(['stats' => collect(), 'block' => null])

@php
    $settings = \App\Support\EdulawSite::settings();
    $siteDescription = $settings['site.short_description'] ?? 'Platform literasi hukum untuk pembelajaran, riset, publikasi, dan kolaborasi publik.';
    $shownStats = collect($stats)->whereIn('label', ['Tulisan Terbit', 'Program Edulaw', 'Peserta', 'Kontributor Aktif'])->values();
@endphp

<section id="tentang-edulaw" class="home-closing text-white" data-home-impact aria-labelledby="home-about-title">
    <div class="section-shell home-closing-grid">
        <div>
            <h2 id="home-about-title">Ruang belajar dan riset hukum untuk kepentingan publik.</h2>
            <p>{{ $siteDescription }}</p>
            <div class="home-closing-actions">
                <a href="{{ $block?->resolved_url ?? route('collaboration.index') }}" class="home-closing-primary">{{ $block?->url_label ?? 'Ajukan Kolaborasi' }}</a>
                <a href="{{ route('about') }}" class="home-closing-secondary">Kenali Edulaw</a>
            </div>
        </div>

        @if ($shownStats->isNotEmpty())
            <dl aria-label="Statistik Edulaw Project">
                @foreach ($shownStats as $stat)
                    <div data-home-impact-stat="{{ $stat['label'] }}">
                        <dd>{{ is_int($stat['value']) ? number_format($stat['value'], 0, ',', '.') : $stat['value'] }}</dd>
                        <dt>{{ $stat['label'] }}</dt>
                    </div>
                @endforeach
            </dl>
        @endif
    </div>
</section>
