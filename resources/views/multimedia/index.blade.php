@extends('layouts.app')

@section('title', 'Multimedia Edukasi Hukum | Edulaw Project')
@section('meta_description', 'Jelajahi video, Shorts/Reels, dan dokumentasi kegiatan Edulaw Project dari kanal resmi YouTube, Instagram, dan Google Photos kami.')
@section('canonical_url', route('multimedia.index'))

@push('head')
    @php
        $youtubeSchemaVideos = collect($youtubeVideos->items())
            ->when($featuredYoutubeVideo, fn ($items) => $items->prepend($featuredYoutubeVideo))
            ->unique('id');

        $multimediaSchemaItems = $youtubeSchemaVideos
            ->concat($shortsReels)
            ->concat($photoAlbums)
            ->unique('id')
            ->map(function ($item): ?array {
                $itemUrl = $item->public_url;

                return $itemUrl ? [
                    'name' => $item->title,
                    'url' => $itemUrl,
                    'image' => $item->thumbnail_url,
                ] : null;
            })
            ->filter()
            ->values()
            ->all();
    @endphp

    @if ($multimediaSchemaItems !== [])
        <x-structured-data :data="\App\Support\StructuredData::itemList($multimediaSchemaItems, 'Multimedia Edukasi Hukum')" />
    @endif

@endpush

@section('content')
@php
    use App\Support\EdulawSite;
    $shortItems = collect($shortsReels ?? [])->values();
    $albumItems = collect($photoAlbums ?? [])->values();
    $featuredVideo = $featuredYoutubeVideo;

    $youtubeUrl = EdulawSite::resolveUrl(EdulawSite::value('social.youtube_url'));
    $instagramUrl = EdulawSite::resolveUrl(EdulawSite::value('social.instagram_url'));
    $collaborationUrl = route('collaboration.index');
    $contactUrl = route('contact.index');

    $dateLabel = fn ($item) => $item?->published_at?->locale('id')->translatedFormat('j F Y') ?: 'Kanal resmi Edulaw';
    $shortPlatform = fn ($item) => $item?->platform === 'youtube' ? 'youtube' : 'instagram';
@endphp

<div class="journal overflow-x-clip">
    <x-shared.primary-hero
        title="Multimedia Literasi Hukum Edulaw"
        description="Video, Shorts/Reels, dan dokumentasi kegiatan Edulaw dari kanal resmi kami."
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Multimedia'],
        ]"
        panel-label="Kanal multimedia"
    >
        @if ($shortItems->isNotEmpty() || $albumItems->isNotEmpty())<a href="#video" class="channel-head-action">Video</a>@endif
        @if ($shortItems->isNotEmpty())<a href="#shorts-reels" class="channel-head-action">Shorts &amp; Reels</a>@endif
        @if ($albumItems->isNotEmpty())<a href="#album-foto" class="channel-head-action">Dokumentasi</a>@endif
    </x-shared.primary-hero>

    <section id="video" class="j-section scroll-mt-20" aria-labelledby="video-list-title">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            @if ($featuredVideo)
                <x-shared.ruled-heading>Video utama</x-shared.ruled-heading>
                <x-multimedia.featured-card :item="$featuredVideo" />
            @endif

            <x-shared.ruled-heading id="video-list-title" :class="$featuredVideo ? 'mt-12' : ''" :url="$youtubeUrl" link="Kanal YouTube" external>Video Pilihan Edulaw</x-shared.ruled-heading>
            @if ($youtubeVideos->isNotEmpty())
                <div class="j-cards">
                    @foreach ($youtubeVideos as $item)
                        <x-multimedia.media-card :item="$item" />
                    @endforeach
                </div>
                <x-multimedia.pagination :paginator="$youtubeVideos" />
            @elseif (! $featuredVideo)
                <p class="j-empty">Video pilihan segera hadir. Diskusi dan pembahasan hukum Edulaw akan ditampilkan dari kanal YouTube resmi kami.</p>
            @endif
        </div>
    </section>

    @if ($shortItems->isNotEmpty())
        <section id="shorts-reels" class="j-section j-tint scroll-mt-20" aria-labelledby="shorts-title">
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <x-shared.ruled-heading id="shorts-title" :url="$instagramUrl" link="Instagram" external>Shorts &amp; Reels</x-shared.ruled-heading>
                <div class="j-cards j-cards-posters j-cards-4">
                    @foreach ($shortItems as $item)
                        <article class="j-card" data-short-media>
                            <a href="{{ $item->media_url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $shortPlatform($item) === 'youtube' ? 'Tonton' : 'Lihat' }} {{ $item->title }} di {{ $shortPlatform($item) === 'youtube' ? 'YouTube' : 'Instagram' }} (membuka tab baru)">
                                <div class="j-photo j-photo-poster">
                                    @if ($item->thumbnail_url)
                                        <x-responsive-image :src="$item->thumbnail_url" :alt="$item->title" loading="lazy" :widths="[320, 480, 640]" sizes="(min-width: 1024px) 300px, 50vw" />
                                    @endif
                                </div>
                                <h3>{{ typo($item->title) }}</h3>
                                <p class="j-meta">{{ $shortPlatform($item) === 'youtube' ? 'YouTube Shorts' : 'Instagram' }} · {{ $dateLabel($item) }}</p>
                            </a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($albumItems->isNotEmpty())
        <section id="album-foto" class="j-section scroll-mt-20" aria-labelledby="album-title">
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <x-shared.ruled-heading id="album-title" note="Google Photos">Dokumentasi Kegiatan</x-shared.ruled-heading>
                <div class="j-cards">
                    @foreach ($albumItems as $item)
                        <article class="j-card" data-album-media>
                            <a href="{{ $item->media_url }}" target="_blank" rel="noopener noreferrer" aria-label="Buka album {{ $item->title }} di Google Photos (membuka tab baru)">
                                <div class="j-photo j-photo-video">
                                    @if ($item->thumbnail_url)
                                        <x-responsive-image :src="$item->thumbnail_url" :alt="$item->title" loading="lazy" :widths="[320, 480, 640]" sizes="(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw" />
                                    @endif
                                </div>
                                <h3>{{ typo($item->title) }}</h3>
                                <p class="j-meta">{{ $dateLabel($item) }}@if ($item->photo_count) · {{ number_format($item->photo_count, 0, ',', '.') }} foto @endif</p>
                            </a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-shared.cta-section
        heading-id="multimedia-collaboration-heading"
        eyebrow="Kolaborasi Multimedia"
        title="Punya gagasan konten hukum?"
        body="Edulaw membuka ruang kolaborasi untuk video, Shorts/Reels, dokumentasi foto, dan konten edukasi hukum."
        :primary-url="$collaborationUrl"
        primary-label="Ajukan Kolaborasi"
        :secondary-url="$contactUrl"
        secondary-label="Hubungi Edulaw"
    />
</div>
@endsection
