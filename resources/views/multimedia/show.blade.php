@extends('layouts.app')

@php
    $sourceUrl = config('diksi-editorial.'.$video->youtube_video_id.'.source');
    $indexReady = $isIndexable ?? \App\Support\PublicContentQuality::multimedia($video);
@endphp

@section('title', $video->title)
@section('meta_description', trim(strip_tags($video->description ?: $video->title)))
@section('canonical_url', $video->watch_url)
@section('robots', $indexReady ? '' : 'noindex,follow')
@section('og_type', 'video.other')
@section('og_image', $video->thumbnail_url)

@push('head')
    @if ($schema = \App\Support\StructuredData::video($video))
        <x-structured-data :data="$schema" />
    @endif
@endpush

@section('content')
<article class="journal overflow-x-clip">
    <x-shared.primary-hero
        :title="$video->title"
        kicker="Video"
        :description="$video->published_at?->locale('id')->translatedFormat('j F Y')"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Multimedia', 'url' => route('multimedia.index')],
            ['label' => 'Detail Video'],
        ]"
    />

    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8 j-detail">
        <div class="j-detail-main">
            <div class="relative aspect-video overflow-hidden rounded-[10px] bg-black">
                <iframe
                    src="https://www.youtube.com/embed/{{ $video->youtube_video_id }}"
                    title="{{ $video->title }}"
                    width="1280" height="720"
                    class="absolute inset-0 h-full w-full"
                    loading="eager"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                    referrerpolicy="strict-origin-when-cross-origin"
                    allowfullscreen
                ></iframe>
            </div>

            <section>
                <x-shared.ruled-heading>Tentang video</x-shared.ruled-heading>
                <div class="j-body whitespace-pre-line">{{ trim(strip_tags($video->description ?? '')) }}</div>
                @if ($sourceUrl)
                    <p class="j-text">Bacaan pendamping: <a href="{{ $sourceUrl }}" class="font-bold text-brand-navy underline underline-offset-4">Liputan resmi Mahkamah Konstitusi RI</a>.</p>
                @endif
                <div class="j-actions"><a href="https://www.youtube.com/watch?v={{ $video->youtube_video_id }}" target="_blank" rel="noopener noreferrer" class="channel-head-action channel-head-action-primary">Tonton di YouTube ↗</a></div>
            </section>
        </div>

        @if ($otherVideos->isNotEmpty())
            <aside class="j-detail-aside" aria-label="Video lainnya">
                <x-shared.ruled-heading :url="route('multimedia.index')" link="Semua Video">Video lainnya</x-shared.ruled-heading>
                <div class="j-videos">
                    @foreach ($otherVideos as $other)
                        <article>
                            <a href="{{ $other->watch_url }}">
                                <div class="j-photo j-photo-video">
                                    @if ($other->thumbnail_url)
                                        <x-responsive-image :src="$other->thumbnail_url" alt="" loading="lazy" :widths="[160, 240, 320]" sizes="128px" />
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <h3>{{ typo($other->title) }}</h3>
                                    @if ($other->published_at)<p class="j-meta">{{ $other->published_at->locale('id')->translatedFormat('j F Y') }}</p>@endif
                                </div>
                            </a>
                        </article>
                    @endforeach
                </div>
            </aside>
        @endif
    </div>
</article>
@endsection
