@props(['program' => null])

@if ($program)
    @php
        $image = edulaw_file_url($program->image ?? null);
        $title = $program->display_title ?? $program->name ?? 'Program Edulaw';
        $category = $program->display_category ?? $program->categoryRelation?->name ?? 'Program';
        $statusLabel = match ($program->status) {
            'upcoming' => 'Akan Datang',
            'ongoing' => 'Berlangsung',
            default => 'Program',
        };
        $format = $program->display_format ?? \Illuminate\Support\Str::headline((string) ($program->format ?? 'Fleksibel'));
        $level = $program->display_level ?? \Illuminate\Support\Str::headline((string) ($program->level ?? 'Umum'));
    @endphp

    <article class="j-row">
        <a href="{{ route('programs.show', $program->slug) }}" class="j-photo j-photo-poster j-photo-contain" tabindex="-1" aria-hidden="true">
            @if ($image)
                <x-responsive-image :src="$image" :alt="$title" loading="lazy" :widths="[160, 240, 320]" sizes="96px" />
            @endif
        </a>
        <div class="min-w-0">
            <p class="j-kicker" data-program-labels><span>{{ $category }}</span> · <span>{{ $statusLabel }}</span></p>
            <h3><a href="{{ route('programs.show', $program->slug) }}">{{ $title }}</a></h3>
            <p class="j-text j-clamp">{{ $program->display_description ?? $program->short_description ?? '' }}</p>
            <p class="j-due">{{ $program->event_date?->locale('id')->translatedFormat('d F Y') ?? 'Tanggal menyusul' }} <span>· {{ $format }} · {{ $level }}</span></p>
        </div>
    </article>
@endif
