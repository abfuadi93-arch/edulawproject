@props(['article', 'level' => 'h3', 'photo' => false, 'text' => true])

@php
    $excerpt = \Illuminate\Support\Str::squish(strip_tags((string) ($article->excerpt ?: $article->content)));
    $hasPhoto = $photo && filled($article->cover_image) && edulaw_file_exists($article->cover_image);
@endphp

<article {{ $attributes->class(['entry', 'entry-photo' => $hasPhoto]) }}>
    <div class="min-w-0">
        <{{ $level }}><a href="{{ route('insights.show', $article->slug) }}">{{ typo($article->title) }}</a></{{ $level }}>
        <p class="entry-meta"><strong>{{ $article->display_author }}</strong>@if ($article->published_at)<time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->locale('id')->translatedFormat('j F Y') }}</time>@endif</p>
        @if ($text && $excerpt !== '')<p class="entry-text">{{ typo(\Illuminate\Support\Str::limit($excerpt, 320, '…', true)) }}</p>@endif
    </div>
    @if ($hasPhoto)
        <a href="{{ route('insights.show', $article->slug) }}" class="j-photo" tabindex="-1" aria-hidden="true">
            <x-responsive-image :src="$article->cover_image_url" alt="" loading="lazy" :widths="[240, 320, 480]" sizes="200px" />
        </a>
    @endif
</article>
