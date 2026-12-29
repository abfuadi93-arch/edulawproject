@props(['article', 'level' => 'h3', 'photo' => false, 'text' => true, 'limit' => 320, 'textBelow' => false])

@php
    $excerpt = \Illuminate\Support\Str::squish(strip_tags((string) ($article->excerpt ?: $article->content)));
    $hasPhoto = $photo && filled($article->cover_image) && edulaw_file_exists($article->cover_image);
@endphp

<article {{ $attributes->class(['entry', 'entry-photo' => $hasPhoto, 'entry-card' => $hasPhoto && $photo === 'card', 'entry-below' => $textBelow]) }}>
    <div class="min-w-0">
        <{{ $level }}><a href="{{ route('insights.show', $article->slug) }}">{{ typo($article->title) }}</a></{{ $level }}>
        <p class="entry-meta"><strong>{{ $article->display_author }}</strong>@if ($article->published_at)<time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->locale('id')->translatedFormat('j F Y') }}</time>@endif</p>
        @if ($text && ! $textBelow && $excerpt !== '')<p class="entry-text">{{ typo(\Illuminate\Support\Str::limit($excerpt, $limit, '…', true)) }}</p>@endif
    </div>
    @if ($hasPhoto)
        <a href="{{ route('insights.show', $article->slug) }}" class="j-photo" tabindex="-1" aria-hidden="true">
            <x-responsive-image :src="$article->cover_image_url" alt="" loading="lazy" :widths="$photo === 'card' ? [240, 320, 480, 640] : [240, 320, 480]" :sizes="$photo === 'card' ? '(min-width: 1024px) 280px, (min-width: 640px) 45vw, 96px' : ($textBelow ? '104px' : '200px')" />
        </a>
    @endif
    @if ($text && $textBelow && $excerpt !== '')
        <p class="entry-text">{{ typo(\Illuminate\Support\Str::limit($excerpt, $limit, '…', true)) }}</p>
    @endif
</article>
