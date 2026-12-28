@props([
    'title',
    'description' => null,
    'eyebrow' => null,
    'breadcrumbs' => [],
    'backgroundImage' => null,
    'backgroundAlt' => '',
    'backgroundPosition' => 'center',
    'stats' => [],
    'panelLabel' => null,
    'uniformHeight' => false,
])

@php
    $heroSrcset = \App\Support\ChannelHero::srcset($backgroundImage);
    $statItems = collect($stats)
        ->map(fn ($item): array => is_array($item) ? $item : [])
        ->filter(fn (array $item): bool => filled($item['label'] ?? null))
        ->take(4)
        ->values();
@endphp

@if ($heroSrcset)
    @push('head')
        <link rel="preload" as="image" type="image/webp" href="{{ $backgroundImage }}" imagesrcset="{{ $heroSrcset }}" imagesizes="100vw" fetchpriority="high">
    @endpush
@endif

<section class="relative isolate overflow-hidden bg-brand-navy py-3 text-white" @if ($uniformHeight) data-uniform-channel-hero @endif>
    @if ($backgroundImage)
        <img
            src="{{ $backgroundImage }}"
            @if ($heroSrcset) srcset="{{ $heroSrcset }}" sizes="100vw" @endif
            loading="eager"
            alt="{{ $backgroundAlt ?: $title }}"
            class="absolute inset-0 -z-20 size-full object-cover opacity-30"
            style="object-position: {{ $backgroundPosition }};"
            fetchpriority="high"
            decoding="async"
        >
    @endif
    <div class="absolute inset-0 -z-10 bg-[linear-gradient(90deg,rgba(5,19,43,0.98)_0%,rgba(8,35,69,0.91)_58%,rgba(13,74,84,0.82)_100%)]"></div>

    <div @class([
        'mx-auto grid max-w-7xl content-center gap-5 px-5 py-5 sm:px-6 sm:py-7 lg:grid-cols-[minmax(0,3fr)_minmax(300px,2fr)] lg:items-center lg:gap-10 lg:px-8 lg:py-4',
        'lg:h-[240px]' => $uniformHeight,
        'lg:min-h-[240px]' => ! $uniformHeight,
    ])>
        <div class="min-w-0">
            @if (! empty($breadcrumbs))
                <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs font-medium text-white/60">
                    @foreach ($breadcrumbs as $breadcrumb)
                        @php
                            $breadcrumbLabel = is_array($breadcrumb) ? ($breadcrumb['label'] ?? null) : null;
                            $breadcrumbUrl = is_array($breadcrumb) ? ($breadcrumb['url'] ?? null) : null;
                        @endphp

                        @if (! $breadcrumbLabel)
                            @continue
                        @endif

                        @if (! $loop->first)
                            <span aria-hidden="true">/</span>
                        @endif

                        @if ($breadcrumbUrl && ! $loop->last)
                            <a href="{{ url($breadcrumbUrl) }}" class="rounded-sm transition hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-amber">
                                {{ $breadcrumbLabel }}
                            </a>
                        @else
                            <span class="text-white">{{ $breadcrumbLabel }}</span>
                        @endif
                    @endforeach
                </nav>
            @endif

            @if ($eyebrow)
                <p class="mt-2 text-[11px] font-bold uppercase tracking-[0.18em] text-brand-amber">{{ $eyebrow }}</p>
            @endif

            <h1 class="mt-1.5 max-w-4xl text-balance font-display text-3xl font-bold leading-tight text-white sm:text-4xl ">{{ $title }}</h1>

            @if ($description)
                <p class="mt-3 max-w-4xl text-pretty text-base font-bold leading-[1.65] text-white/90 sm:text-lg sm:leading-7 ">{{ $description }}</p>
            @endif

        </div>

        @if ($statItems->isNotEmpty())
            <dl @class([
                'grid overflow-hidden rounded-[14px] border border-white/15 bg-white/10 backdrop-blur-sm',
                'grid-cols-2' => $statItems->count() > 1,
                'w-fit min-w-44 lg:justify-self-end' => $statItems->count() === 1,
            ]) @if ($panelLabel) aria-label="{{ $panelLabel }}" @endif>
                @foreach ($statItems as $stat)
                    <div @class([
                        'min-w-0 border-white/15 p-3',
                        'border-l' => $loop->iteration % 2 === 0,
                        'border-t' => $loop->iteration > 2,
                        'col-span-2' => $statItems->count() === 3 && $loop->last,
                    ])>
                        <dd class="font-display text-2xl font-bold tabular-nums text-brand-gold-light">{{ $stat['value'] ?? '0' }}</dd>
                        <dt class="mt-1 text-[11px] font-bold uppercase leading-4 tracking-[0.1em] text-white/70">{{ $stat['label'] }}</dt>
                    </div>
                @endforeach
            </dl>
        @elseif (! $slot->isEmpty())
            <div class="min-w-0 overflow-hidden rounded-[14px] border border-white/15 bg-white/10 p-2 backdrop-blur-sm" @if ($panelLabel) aria-label="{{ $panelLabel }}" @endif>
                {{ $slot }}
            </div>
        @endif
    </div>
</section>
