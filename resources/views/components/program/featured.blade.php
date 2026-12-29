@props([
    'program' => null,
])

@if ($program)
    @php
        $detailUrl = \Illuminate\Support\Facades\Route::has('programs.show')
            ? route('programs.show', $program->slug)
            : url('/program/'.$program->slug);

        $image = edulaw_file_url($program->image ?? null);
        $title = $program->display_title ?? $program->name ?? 'Program Edulaw';
        $description = $program->description ?: ($program->short_description ?? '');
        preg_match_all('/<p\b[^>]*>(.*?)<\/p\s*>/is', $description, $paragraphMatches);
        $paragraphs = $paragraphMatches[1] ?: preg_split('/(?:\r?\n\s*){2,}/', $description);
        $excerpt = collect($paragraphs)
            ->map(fn ($paragraph) => \Illuminate\Support\Str::squish(html_entity_decode(strip_tags(
                preg_replace('/<br\s*\/?\s*>/i', ' ', $paragraph)
            ), ENT_QUOTES | ENT_HTML5, 'UTF-8')))
            ->first(fn ($paragraph) => $paragraph !== '') ?? '';
        $category = $program->display_category ?? $program->categoryRelation?->name ?? 'Program';
        $date = $program->event_date ? $program->event_date->locale('id')->translatedFormat('j F Y') : 'Tanggal menyusul';
        $format = $program->display_format ?? \Illuminate\Support\Str::headline((string) ($program->format ?? 'Fleksibel'));
        $level = $program->display_level ?? \Illuminate\Support\Str::headline((string) ($program->level ?? 'Umum'));
        $location = $program->location ?: 'Lokasi menyusul';
    @endphp

    <section class="j-section" aria-labelledby="featured-program-heading">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <x-shared.ruled-heading>Program utama</x-shared.ruled-heading>
            <article class="j-feature j-feature-poster" data-featured-program>
                <a href="{{ $detailUrl }}" class="j-photo j-photo-poster j-photo-contain" tabindex="-1" aria-hidden="true">
                    @if ($image)
                        <x-responsive-image :src="$image" :alt="$title" loading="eager" :widths="[320, 480, 640]" sizes="300px" />
                    @endif
                </a>
                <div class="min-w-0">
                    <p class="j-kicker">{{ $category }}</p>
                    <h3 id="featured-program-heading"><a href="{{ $detailUrl }}">{{ $title }}</a></h3>
                    <p class="j-text">{{ $excerpt }}</p>
                    <p class="j-meta"><strong>{{ $date }}</strong> · {{ $format }} · {{ $level }} · {{ $location }}</p>
                    <div class="j-actions"><a href="{{ $detailUrl }}" class="channel-head-action channel-head-action-primary">Lihat Detail Program</a></div>
                </div>
            </article>
        </div>
    </section>
@endif
