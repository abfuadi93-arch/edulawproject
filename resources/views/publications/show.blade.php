@extends('layouts.app')

@php
    $indexReady = $isIndexable ?? \App\Support\PublicContentIndexability::publication($publication);
@endphp

@section('title', $publication->share_preview_title)
@section('meta_description', $publication->share_preview_description)
@section('canonical_url', route('publications.show', $publication->slug))
@section('robots', $indexReady ? '' : 'noindex,follow')
@section('og_type', 'article')
@section('og_image', $publication->share_preview_image_url ?: asset('images/hero/hero-edulaw.jpg'))
@section('og_image_alt', $publication->title)

@push('head')
    <x-structured-data :data="\App\Support\StructuredData::publication($publication)" />
    <x-structured-data :data="\App\Support\StructuredData::breadcrumbs([
        ['name' => 'Beranda', 'url' => route('home')],
        ['name' => 'Riset dan Publikasi', 'url' => route('publications.index')],
        ['name' => $publication->title, 'url' => route('publications.show', $publication->slug)],
    ])" />
@endpush

@section('content')
@php
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $indexUrl = Route::has('publications.index') ? route('publications.index') : url('/riset-publikasi');
    $collaborationUrl = Route::has('collaboration.index') ? route('collaboration.index') : url('/kolaborasi');

    $coverImage = edulaw_file_url($publication->cover_image ?? null);
    $pdfUrl = $hasPdfFile ? route('publications.download', $publication->slug) : null;
    $pdfPreviewUrl = $hasPdfFile ? route('publications.preview', $publication->slug).'#page=1&toolbar=0&navpanes=0&scrollbar=0&view=FitH' : null;
    $externalUrl = \App\Support\EdulawSite::resolveUrl($publication->external_url);

    $typeName = $publication?->type?->name
        ?? $publication?->publicationType?->name
        ?? $publication?->publication_type
        ?? $publication?->type
        ?? 'Publikasi';

    $authorCollection = isset($publication->authors)
        ? $publication->authors
            ->filter(fn ($author) => $author->is_active !== false)
            ->sortBy(fn ($author) => $author->pivot?->author_order ?? 999)
            ->values()
        : collect();

    $authorNames = $authorCollection->pluck('name')->filter()->join(', ');
    $sourceName = trim((string) ($publication->source_name ?: 'Edulaw Project'));
    $creatorLabel = $authorNames ? 'Penulis' : 'Penerbit';
    $creatorValue = $authorNames ?: $sourceName;

    $publicationDate = $publication->publication_date_display;

    $documentFormat = $pdfUrl ? 'PDF digital' : 'Dokumen digital';
    $pageOrFormatLabel = $publication->page_count ? 'Jumlah Halaman' : 'Format';
    $pageOrFormatValue = $publication->page_count ? $publication->page_count.' halaman' : $documentFormat;
    $languageLabel = match ($publication->language) {
        'en' => 'English',
        default => 'Indonesia',
    };
    $statusLabel = match ($publication->status) {
        'published' => 'Terbit',
        'draft' => 'Draf',
        'archived' => 'Arsip',
        default => Str::headline((string) ($publication->status ?: 'Dokumen')),
    };

    $summarySource = \App\Support\PublicContentIndexability::publicationSummary($publication);
    $summaryText = trim(strip_tags((string) $summarySource));
    $genericSummaryNeedles = [
        'publikasi edulaw project untuk mendukung literasi hukum',
        'riset kebijakan, dan penguatan pengetahuan publik',
    ];
    $summaryIsGeneric = blank($summaryText)
        || Str::of($summaryText)->lower()->contains($genericSummaryNeedles);
    $summaryIsHtml = Str::contains((string) $summarySource, ['<p', '<br', '<ul', '<ol', '<div']);
    $summaryParagraphs = collect(preg_split('/\R{2,}/', $summaryText) ?: [])
        ->map(fn ($paragraph) => trim($paragraph))
        ->filter()
        ->values();
    $normalizeList = fn ($value) => collect(is_array($value) ? $value : [])
        ->map(fn ($item) => is_array($item) ? ($item['item'] ?? $item['text'] ?? $item['value'] ?? null) : $item)
        ->map(fn ($item): string => trim(strip_tags((string) $item)))
        ->filter()
        ->values();
    $paragraphsFor = fn ($value) => collect(preg_split('/\R{2,}/', trim(strip_tags((string) $value))) ?: [])
        ->map(fn ($paragraph): string => trim($paragraph))
        ->filter()
        ->values();
    $researchQuestions = $normalizeList($publication->research_questions);
    $keyFindings = $normalizeList($publication->key_findings);
    $substantiveSections = collect([
        ['id' => 'metode', 'title' => 'Metode', 'body' => $publication->methodology],
        ['id' => 'kontribusi', 'title' => 'Kontribusi', 'body' => $publication->contribution],
        ['id' => 'implikasi', 'title' => 'Implikasi', 'body' => $publication->implications],
    ])->filter(fn (array $section): bool => filled($section['body']))->values();

    $tags = collect($publication->tags ?? []);
    $relatedCollection = collect($relatedPublications ?? $related ?? collect());

    $metadataRows = collect([
        ['label' => $creatorLabel, 'value' => $creatorValue],
        ['label' => 'Tahun / Tanggal Publikasi', 'value' => $publicationDate],
        ['label' => 'Tipe Publikasi', 'value' => $typeName],
        ['label' => $pageOrFormatLabel, 'value' => $pageOrFormatValue],
        ['label' => 'Bahasa', 'value' => $languageLabel],
        ['label' => 'Status Dokumen', 'value' => $statusLabel],
    ])->filter(fn ($row) => filled($row['value']))->values();

    $relatedTypeName = fn ($item): string => $item?->type?->name
        ?? $item?->publicationType?->name
        ?? $item?->publication_type
        ?? $item?->type
        ?? 'Publikasi';

    $relatedYear = fn ($item): string => $item->publication_year ?: 'Dokumen digital';
@endphp

<div class="journal publication-show overflow-x-clip">
    <x-shared.primary-hero
        :title="$publication->title"
        :kicker="$typeName"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Riset & Publikasi', 'url' => $indexUrl],
            ['label' => 'Detail Publikasi'],
        ]"
    />

    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8 j-detail">
        <div class="j-detail-main">
            @if (! $summaryIsGeneric)
                <article id="ringkasan">
                    <x-shared.ruled-heading>Ringkasan</x-shared.ruled-heading>
                    <div class="edulaw-readable j-body">
                        @if ($summaryIsHtml)
                            {!! $summarySource !!}
                        @else
                            @foreach ($summaryParagraphs as $paragraph)
                                <p>{{ $paragraph }}</p>
                            @endforeach
                        @endif
                    </div>
                </article>
            @endif

            @if ($researchQuestions->isNotEmpty())
                <section id="fokus-penelitian">
                    <x-shared.ruled-heading>Fokus penelitian</x-shared.ruled-heading>
                    <ul class="j-bullets">
                        @foreach ($researchQuestions as $question)
                            <li>{{ $question }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($keyFindings->isNotEmpty())
                <section id="temuan-utama">
                    <x-shared.ruled-heading>Temuan utama</x-shared.ruled-heading>
                    <ol class="j-numbered">
                        @foreach ($keyFindings as $finding)
                            <li><span aria-hidden="true">{{ $loop->iteration }}</span><p>{{ $finding }}</p></li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @foreach ($substantiveSections as $section)
                <section id="{{ $section['id'] }}">
                    <x-shared.ruled-heading>{{ $section['title'] }}</x-shared.ruled-heading>
                    <div class="edulaw-readable j-body">
                        @foreach ($paragraphsFor($section['body']) as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <section id="preview-pdf">
                <x-shared.ruled-heading>Dokumen</x-shared.ruled-heading>
                @if ($pdfPreviewUrl)
                    <div class="j-frame">
                        <iframe src="{{ $pdfPreviewUrl }}" title="Preview dokumen {{ $publication->title }}" loading="lazy" class="h-[520px] w-full bg-white lg:h-[720px]"></iframe>
                    </div>
                @else
                    <p class="j-text" style="margin-top: 0">Dokumen PDF belum tersedia.{{ $externalUrl ? ' Dokumen lengkap dapat dibaca di sumber publikasinya.' : '' }}</p>
                    @if ($externalUrl)
                        <div class="j-actions"><a href="{{ $externalUrl }}" target="_blank" rel="noopener noreferrer" class="channel-head-action channel-head-action-primary">Buka Sumber Publikasi ↗</a></div>
                    @endif
                @endif
            </section>
        </div>

        <aside class="j-detail-aside j-detail-first" aria-label="Detail publikasi">
            @if ($coverImage)
                <div class="j-photo j-photo-page max-lg:hidden">
                    <x-responsive-image :src="$coverImage" :alt="'Sampul '.$publication->title" loading="eager" fetchpriority="high" :widths="[320, 480, 640]" sizes="340px" onerror="this.parentNode.remove()" />
                </div>
            @endif
            <section>
                <x-shared.ruled-heading>Detail publikasi</x-shared.ruled-heading>
                <dl class="j-facts">
                    @foreach ($metadataRows as $row)
                        <div><dt>{{ $row['label'] }}</dt><dd>{{ $row['value'] }}</dd></div>
                    @endforeach
                </dl>
                @if ($pdfUrl)
                    <div class="j-stack mt-5"><a href="{{ $pdfUrl }}" class="channel-head-action channel-head-action-primary">Unduh Publikasi</a></div>
                @endif
            </section>
            @if ($tags->isNotEmpty())
                <section>
                    <x-shared.ruled-heading>Kata kunci</x-shared.ruled-heading>
                    <p class="j-tags mt-3">@foreach ($tags as $tag)<span>{{ $tag->name }}</span>@endforeach</p>
                </section>
            @endif
        </aside>
    </div>

    @if ($relatedCollection->isNotEmpty())
        <section class="j-section" style="padding-top: 0">
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <x-shared.ruled-heading :url="$indexUrl" link="Semua Publikasi">Publikasi terkait</x-shared.ruled-heading>
                <div class="j-points" style="--points: 3">
                    @foreach ($relatedCollection->take(3) as $relatedPublication)
                        <article class="j-card">
                            <a href="{{ route('publications.show', $relatedPublication->slug) }}">
                                <p class="j-kicker">{{ $relatedTypeName($relatedPublication) }}</p>
                                <h3>{{ typo($relatedPublication->title) }}</h3>
                                <p class="j-meta">{{ $relatedYear($relatedPublication) }}</p>
                            </a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-shared.cta-collaboration
        eyebrow="Kolaborasi Riset"
        title="Kembangkan riset dan literasi hukum tanpa batas bersama Edulaw Project."
        body="Kami membuka ruang kolaborasi untuk riset, publikasi, diskusi, dan penguatan kebijakan hukum yang berdampak bagi masyarakat."
        :primary-url="$collaborationUrl"
        primary-label="Ajukan Kolaborasi"
        :secondary-url="$indexUrl"
        secondary-label="Lihat Publikasi Lainnya"
    />
</div>
@endsection
