@props(['program' => null])

@if ($program)
    @php
        $image = edulaw_file_url($program->image ?? null);
        $title = $program->display_title ?? $program->name ?? 'Program Edulaw';
    @endphp

    <article class="j-card" data-program-archive-card>
        <a href="{{ route('programs.show', $program->slug) }}">
            <div class="j-photo j-photo-poster j-photo-contain">
                @if ($image)
                    <x-responsive-image :src="$image" :alt="'Poster '.$title" width="480" height="600" loading="lazy" decoding="async" onerror="this.remove()" :widths="[160, 320, 480]" sizes="(min-width: 1024px) 230px, 50vw" />
                @endif
            </div>
            <h3>{{ $title }}</h3>
            <p class="j-meta">{{ $program->event_date?->locale('id')->translatedFormat('j F Y') ?? ($program->display_category ?? 'Program') }}</p>
        </a>
    </article>
@endif
