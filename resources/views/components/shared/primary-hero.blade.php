@props([
    'title',
    'description' => null,
    'kicker' => null,
    'breadcrumbs' => [],
    'stats' => [],
    'panelLabel' => null,
])

@php
    $statItems = collect($stats)
        ->filter(fn ($item): bool => is_array($item) && filled($item['label'] ?? null))
        ->take(4)
        ->values();
    $breadcrumbItems = collect($breadcrumbs)
        ->filter(fn ($item): bool => is_array($item) && filled($item['label'] ?? null))
        ->values();
@endphp

<header class="channel-head" data-channel-head>
    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
        @if ($breadcrumbItems->isNotEmpty())
            <nav aria-label="Breadcrumb" class="channel-head-crumbs">
                @foreach ($breadcrumbItems as $breadcrumb)
                    @if (! $loop->first)<span aria-hidden="true">/</span>@endif
                    @if (filled($breadcrumb['url'] ?? null) && ! $loop->last)
                        <a href="{{ url($breadcrumb['url']) }}">{{ $breadcrumb['label'] }}</a>
                    @else
                        <span aria-current="page">{{ $breadcrumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        @endif

        <div class="channel-head-row">
            <div class="min-w-0">
                @if ($kicker)<p class="j-kicker">{{ $kicker }}</p>@endif
                <h1>{{ typo($title) }}</h1>
                @if ($description)<p class="channel-head-text">{{ $description }}</p>@endif
            </div>

            @if ($statItems->isNotEmpty())
                <dl class="channel-head-stats" @if ($panelLabel) aria-label="{{ $panelLabel }}" @endif>
                    @foreach ($statItems as $stat)
                        <div>
                            <dt>{{ $stat['label'] }}</dt>
                            <dd>{{ $stat['value'] ?? '0' }}</dd>
                        </div>
                    @endforeach
                </dl>
            @elseif (! $slot->isEmpty())
                <div class="channel-head-aside" @if ($panelLabel) role="group" aria-label="{{ $panelLabel }}" @endif>{{ $slot }}</div>
            @endif
        </div>
    </div>
</header>
