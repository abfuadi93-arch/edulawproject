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
        :description="$video->published_at?->locale('id')->translatedFormat('d F Y')"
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
        </div>
        <div class="min-w-0">
            <x-shared.ruled-heading>Tentang video</x-shared.ruled-heading>
            <div class="j-body whitespace-pre-line">{{ trim(strip_tags($video->description ?? '')) }}</div>
            @if ($sourceUrl)
                <p class="j-text">Bacaan pendamping: <a href="{{ $sourceUrl }}" class="font-bold text-brand-navy underline underline-offset-4">Liputan resmi Mahkamah Konstitusi RI</a>.</p>
            @endif
            <div class="j-actions"><a href="https://www.youtube.com/watch?v={{ $video->youtube_video_id }}" target="_blank" rel="noopener noreferrer" class="channel-head-action channel-head-action-primary">Tonton di YouTube ↗</a></div>
        </div>
    </div>
</article>
@endsection
