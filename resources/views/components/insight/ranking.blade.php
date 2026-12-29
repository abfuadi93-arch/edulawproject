@props(['articles'])

<section id="editorial-popular" class="editorial-ranking">
    <x-shared.ruled-heading>Paling banyak dibaca</x-shared.ruled-heading>
    <ol>
        @foreach ($articles as $article)
            <li data-most-read-item>
                <a href="{{ route('insights.show', $article->slug) }}">
                    <span class="editorial-rank" aria-hidden="true">{{ $loop->iteration }}</span>
                    <div class="min-w-0">
                        <h3>{{ typo($article->title) }}</h3>
                        <p class="editorial-byline">{{ $article->display_author }}</p>
                    </div>
                </a>
            </li>
        @endforeach
    </ol>
</section>
