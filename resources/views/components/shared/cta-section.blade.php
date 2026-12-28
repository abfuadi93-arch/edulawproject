@props([
    'eyebrow' => 'Kolaborasi',
    'title' => 'Bangun ruang literasi hukum bersama Edulaw Project.',
    'body' => 'Edulaw Project terbuka untuk kerja sama program edukasi hukum, diskusi publik, riset, publikasi, pelatihan, dan pengembangan ekosistem literasi hukum.',
    'primaryUrl' => null,
    'primaryLabel' => 'Ajukan Kerja Sama',
    'secondaryUrl' => null,
    'secondaryLabel' => null,
    'headingId' => null,
])

@php
    $resolvedHeadingId = $headingId ?: Illuminate\Support\Str::slug($eyebrow).'-cta-title';
@endphp

<section class="shared-cta-section" aria-labelledby="{{ $resolvedHeadingId }}">
    <div class="section-shell shared-cta">
        <div class="min-w-0">
            <h2 id="{{ $resolvedHeadingId }}">{{ $title }}</h2>
            <p>{{ strip_tags((string) $body) }}</p>
        </div>
        <div class="shared-cta-actions">
            <a href="{{ $primaryUrl ?? route('collaboration.index') }}" class="channel-head-action channel-head-action-primary">{{ $primaryLabel }}</a>
            @if (filled($secondaryUrl) && filled($secondaryLabel))
                <a href="{{ $secondaryUrl }}" class="channel-head-action">{{ $secondaryLabel }}</a>
            @endif
        </div>
    </div>
</section>
