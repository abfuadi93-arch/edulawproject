@extends('layouts.app')

@php
    $indexReady = $isIndexable ?? \App\Support\PublicContentIndexability::program($program);
@endphp

@section('title', $program->seo_title ?: $program->display_title)
@section('meta_description', $program->seo_description ?: \Illuminate\Support\Str::limit(strip_tags($program->short_description ?: ($program->description ?: 'Program Edulaw Project.')), 160))
@section('canonical_url', route('programs.show', $program->slug))
@section('robots', $indexReady ? '' : 'noindex,follow')
@section('og_type', 'article')
@section('og_image', edulaw_file_url($program->og_image ?: ($program->hero_image ?: $program->image), 'images/hero/hero-edulaw.jpg'))
@section('og_image_alt', $program->display_title)

@push('head')
    @if ($eventSchema = \App\Support\StructuredData::event($program))
        <x-structured-data :data="$eventSchema" />
    @endif
    <x-structured-data :data="\App\Support\StructuredData::breadcrumbs([
        ['name' => 'Beranda', 'url' => route('home')],
        ['name' => 'Program', 'url' => route('programs.index')],
        ['name' => $program->display_title, 'url' => route('programs.show', $program->slug)],
    ])" />
@endpush

@section('content')
@php
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $programTitle = $program->name ?: $program->display_title;
    $categoryLabel = $program->display_category ?: 'Program Edulaw';
    $statusLabel = $program->display_status ?: 'Terjadwal';
    $durationLabel = $program->duration ?: null;
    $formatLabel = $program->display_format;
    $levelLabel = $program->display_level ?: $program->level;
    $eventDateLabel = $program->eventDateLabel();
    $languageLabel = $program->language ?: 'Indonesia';
    $subtitle = $program->subtitle;
    $detailDescription = $program->getRawOriginal('description');
    $descriptionIsHtml = Str::contains((string) $detailDescription, ['<p', '<br', '<ul', '<ol', '<div']);
    $descriptionParagraphs = collect(preg_split('/\R{2,}/', trim((string) $detailDescription)) ?: [])
        ->map(fn ($paragraph) => trim($paragraph))
        ->filter()
        ->values();

    $resolveImageUrl = fn ($path): ?string => is_string($path) ? edulaw_file_url($path) : null;
    $programPoster = $program->image_url ?: edulaw_file_url($program->image ?? null);

    $collaborationUrl = Route::has('collaboration.index') ? route('collaboration.index') : url('/kolaborasi');
    $registrationUrl = $program->requires_registration === false || $program->registration_unavailable ? null : ($program->registration_url ?: null);
    $programCta = $program->program_cta;
    $primaryButtonLabel = $programCta['label'] ?? null;
    $primaryButtonUrl = $programCta['url'] ?? null;
    $secondaryButtonLabel = $program->secondary_button_text ?: 'Diskusikan Kolaborasi';
    $secondaryButtonUrl = $program->secondary_button_url ?: $collaborationUrl;
    $showSecondaryButton = rtrim(url($secondaryButtonUrl), '/') !== rtrim(url($primaryButtonUrl ?: '/'), '/');

    $heroAudienceLabel = $levelLabel ?: $program->audience;
    $learningItems = collect($program->learning_points ?? [])
        ->map(fn ($item) => is_array($item) ? ($item['point'] ?? $item['text'] ?? null) : $item)
        ->map(fn ($item) => trim((string) $item))
        ->filter()
        ->values();

    $speakers = collect($program->speakers ?? [])
        ->map(function ($speaker) use ($resolveImageUrl) {
            if (is_string($speaker)) {
                return [
                    'name' => $speaker,
                    'title' => null,
                    'role' => null,
                    'image' => null,
                    'bio' => null,
                    'type' => 'Person',
                ];
            }

            if (! is_array($speaker)) {
                return null;
            }

            $image = $speaker['image_url']
                ?? $speaker['image']
                ?? $speaker['photo']
                ?? $speaker['avatar']
                ?? null;

            return [
                'name' => $speaker['name'] ?? null,
                'type' => $speaker['type'] ?? 'Person',
                'title' => $speaker['title'] ?? $speaker['position'] ?? null,
                'role' => $speaker['role'] ?? null,
                'image' => $resolveImageUrl($image),
                'bio' => filled($speaker['bio'] ?? null) ? trim(strip_tags((string) $speaker['bio'])) : null,
            ];
        })
        ->filter(fn ($speaker) => is_array($speaker) && filled($speaker['name']))
        ->values();

    $moderator = filled($program->moderator_name)
        ? [
            'name' => $program->moderator_name,
            'title' => $program->moderator_affiliation,
        ]
        : null;

    $programPlanCards = collect([
        ['label' => 'Orientasi', 'body' => $program->orientation],
        ['label' => 'Metode', 'body' => $program->method],
        ['label' => 'Output', 'body' => $program->output],
    ])->filter(fn ($card) => filled($card['body']))->values();

    $sidebarRows = collect([
        ['label' => 'Status', 'value' => $statusLabel],
        ['label' => 'Biaya', 'value' => $program->display_price ?: 'Belum diumumkan'],
        ['label' => 'Pendaftaran', 'value' => $program->registration_status_label],
        ['label' => 'Format', 'value' => $formatLabel],
        ['label' => 'Durasi', 'value' => $durationLabel],
        ['label' => $levelLabel ? 'Level' : 'Peserta', 'value' => $heroAudienceLabel],
        ['label' => 'Target Peserta', 'value' => $program->audience !== $heroAudienceLabel ? $program->audience : null],
        ['label' => 'Sertifikat', 'value' => $program->certificate_available ? 'Tersedia' : null],
        ['label' => 'Bahasa', 'value' => $languageLabel],
        ['label' => 'Platform', 'value' => in_array($program->format, ['online', 'hybrid']) ? $program->platform : null],
        ['label' => 'Mitra', 'value' => collect($program->collaborators)->pluck('name')->filter()->join(', ')],
    ])->filter(fn ($row) => filled($row['value']))->values();

    $supportLinks = collect([
        ['label' => $program->registration_unavailable ? 'Informasi Pendaftaran' : 'Pendaftaran', 'url' => ! in_array($registrationUrl, [$primaryButtonUrl, $secondaryButtonUrl], true) ? $registrationUrl : null],
        ['label' => 'Dokumentasi YouTube', 'url' => $program->youtube_url],
        ['label' => 'Materi Program', 'url' => $program->material_link],
    ])->filter(fn ($link) => filled($link['url']))->values();

    $initials = fn (string $name): string => Str::of($name)
        ->explode(' ')
        ->filter()
        ->map(fn ($part) => Str::substr($part, 0, 1))
        ->take(2)
        ->implode('') ?: 'EP';

    $relatedPrograms = collect($relatedPrograms ?? []);
@endphp

<div class="journal overflow-x-clip">
    <x-shared.primary-hero
        :title="$programTitle"
        :kicker="$categoryLabel"
        :description="$subtitle"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Program', 'url' => route('programs.index')],
            ['label' => 'Detail Program'],
        ]"
    />

    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8 j-detail">
        <div class="j-detail-main">
            @if ($program->hero_image_url && $program->hero_image_url !== $programPoster)
                <div class="j-photo" style="aspect-ratio: 16 / 9">
                    <x-responsive-image :src="$program->hero_image_url" :alt="$programTitle" loading="eager" fetchpriority="high" :widths="[480, 640, 960, 1280]" sizes="(min-width: 1024px) 820px, 100vw" />
                </div>
            @endif

            <x-program.event-details :program="$program" />

            @if ($detailDescription)
                <section>
                    <x-shared.ruled-heading>Tentang program</x-shared.ruled-heading>
                    <div class="edulaw-readable j-body">
                        @if ($descriptionIsHtml)
                            {!! $detailDescription !!}
                        @else
                            @foreach ($descriptionParagraphs as $paragraph)
                                <p>{{ $paragraph }}</p>
                            @endforeach
                        @endif
                    </div>
                </section>
            @endif

            @if ($learningItems->isNotEmpty())
                <section>
                    <x-shared.ruled-heading>Yang dipelajari</x-shared.ruled-heading>
                    <ul class="j-bullets">
                        @foreach ($learningItems as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($speakers->isNotEmpty() || $moderator)
                <section>
                    <x-shared.ruled-heading>Narasumber</x-shared.ruled-heading>
                    <div class="j-rows">
                        @foreach ($speakers as $speaker)
                            <article class="j-row j-row-square">
                                @if ($speaker['image'])
                                    <div class="j-photo"><x-responsive-image :src="$speaker['image']" :alt="$speaker['name']" loading="lazy" style="object-position: top" :widths="[96, 160, 240]" sizes="96px" /></div>
                                @else
                                    <div class="j-initials" aria-hidden="true">{{ $initials($speaker['name']) }}</div>
                                @endif
                                <div class="min-w-0">
                                    <h3>{{ $speaker['name'] }}</h3>
                                    <p class="j-meta">{{ collect([$speaker['role'] ?? null, $speaker['title'] ?: ($speaker['type'] === 'PerformingGroup' ? 'Kelompok' : 'Narasumber')])->filter()->join(' · ') }}</p>
                                    @if ($speaker['bio'])<p class="j-meta">{{ $speaker['bio'] }}</p>@endif
                                </div>
                            </article>
                        @endforeach
                        @if ($moderator)
                            <article class="j-row j-row-square">
                                <div class="j-initials" aria-hidden="true">{{ $initials($moderator['name']) }}</div>
                                <div class="min-w-0">
                                    <h3>{{ $moderator['name'] }}</h3>
                                    <p class="j-meta">{{ collect(['Moderator', $moderator['title']])->filter()->join(' · ') }}</p>
                                </div>
                            </article>
                        @endif
                    </div>
                </section>
            @endif

            @if ($programPlanCards->isNotEmpty())
                <section>
                    <x-shared.ruled-heading>Rancangan program</x-shared.ruled-heading>
                    <div class="j-points" style="--points: {{ $programPlanCards->count() }}">
                        @foreach ($programPlanCards as $card)
                            <article>
                                <h3>{{ $card['label'] }}</h3>
                                <p class="j-text">{{ $card['body'] }}</p>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if (filled($program->gallery_images))
                <section aria-labelledby="program-gallery-title">
                    <x-shared.ruled-heading id="program-gallery-title">Galeri Acara</x-shared.ruled-heading>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($program->gallery_images as $galleryImage)
                            <a href="{{ edulaw_file_url($galleryImage) }}" target="_blank" rel="noopener" class="j-photo aspect-[4/3]">
                                <x-responsive-image :src="edulaw_file_url($galleryImage)" :alt="$programTitle.' — foto '.$loop->iteration" loading="lazy" :widths="[320, 480, 640]" sizes="(min-width: 1024px) 33vw, 50vw" />
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($program->notes)
                <p class="j-note"><strong>Catatan.</strong> {{ $program->notes }}</p>
            @endif
        </div>

        <aside class="j-detail-aside j-detail-first" aria-label="Pendaftaran dan poster">
            <section>
                <x-shared.ruled-heading>Informasi program</x-shared.ruled-heading>
                <dl class="j-facts">
                    @foreach ($sidebarRows as $row)
                        <div><dt>{{ $row['label'] }}</dt><dd>{{ $row['value'] }}</dd></div>
                    @endforeach
                </dl>
                @if ($program->registration_opens_date)
                    <p class="j-meta">Pendaftaran dibuka pada <time datetime="{{ $program->registration_opens_date->toIso8601String() }}"><strong>{{ $program->registration_opens_date->locale('id')->translatedFormat('d F Y, H:i') }} {{ $program->timezone_label }}</strong></time>.</p>
                @endif
                <div class="j-stack mt-5">
                    @if ($primaryButtonUrl)
                        <a href="{{ $primaryButtonUrl }}" @if (Str::startsWith($primaryButtonUrl, ['http://', 'https://'])) target="_blank" rel="noopener" @endif class="channel-head-action channel-head-action-primary">{{ $primaryButtonLabel }}</a>
                    @elseif ($primaryButtonLabel)
                        <p class="j-meta">{{ $primaryButtonLabel }}</p>
                    @endif
                    @if ($showSecondaryButton)
                        <a href="{{ $secondaryButtonUrl }}" @if (Str::startsWith($secondaryButtonUrl, ['http://', 'https://'])) target="_blank" rel="noopener" @endif class="channel-head-action">{{ $secondaryButtonLabel }}</a>
                    @endif
                    @foreach ($supportLinks as $link)
                        <a href="{{ $link['url'] }}" target="_blank" rel="noopener" class="channel-head-action">{{ $link['label'] }} ↗</a>
                    @endforeach
                </div>
            </section>

            @if ($programPoster)
                <a href="{{ $programPoster }}" target="_blank" rel="noopener" class="j-photo j-photo-poster j-photo-contain" aria-label="Lihat poster penuh {{ $programTitle }} (membuka tab baru)">
                    <x-responsive-image :src="$programPoster" :alt="'Poster '.$programTitle" loading="lazy" :widths="[320, 480, 640]" sizes="(min-width: 1024px) 340px, 100vw" />
                </a>
            @endif
        </aside>
    </div>

    @if ($relatedPrograms->isNotEmpty())
        <section class="j-section" style="padding-top: 0">
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <x-shared.ruled-heading :url="route('programs.archive')" link="Semua Arsip">Program terkait</x-shared.ruled-heading>
                <div class="j-cards j-cards-posters">
                    @foreach ($relatedPrograms as $related)
                        <x-program.archive-card :program="$related" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-shared.cta-collaboration
        eyebrow="Kolaborasi"
        title="Bangun Literasi Hukum Bersama Edulaw Project"
        body="Edulaw Project terbuka untuk kolaborasi program, diskusi, pelatihan, riset, dan pengembangan kapasitas hukum yang relevan dengan kebutuhan komunitas atau institusi Anda."
        :primary-url="$collaborationUrl"
        primary-label="Ajukan Kolaborasi"
        :secondary-url="route('programs.index')"
        secondary-label="Lihat Program Lain"
    />
</div>
@endsection
