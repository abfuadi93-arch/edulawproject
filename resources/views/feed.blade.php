{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
@php
    $xml = fn (?string $value): string => htmlspecialchars(
        \Illuminate\Support\Str::squish(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? ''),
        ENT_XML1 | ENT_QUOTES,
        'UTF-8',
    );
@endphp
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/">
<channel>
    <title>Editorial Edulaw Project</title>
    <link>{{ route('insights.index') }}</link>
    <atom:link href="{{ route('feed') }}" rel="self" type="application/rss+xml"/>
    <description>Analisis hukum, regulasi, dan kebijakan publik dari Edulaw Project.</description>
    <language>id</language>
@if ($insights->isNotEmpty())
    <lastBuildDate>{{ $insights->first()->published_at?->toRssString() }}</lastBuildDate>
@endif
@foreach ($insights as $insight)
    <item>
        <title>{!! $xml($insight->title) !!}</title>
        <link>{{ route('insights.show', $insight->slug) }}</link>
        <guid isPermaLink="true">{{ route('insights.show', $insight->slug) }}</guid>
@if ($insight->published_at)
        <pubDate>{{ $insight->published_at->toRssString() }}</pubDate>
@endif
@foreach ($insight->authors as $author)
        <dc:creator>{!! $xml($author->name) !!}</dc:creator>
@endforeach
@foreach ($insight->legalFields as $field)
        <category>{!! $xml($field->name) !!}</category>
@endforeach
        <description>{!! $xml(\Illuminate\Support\Str::limit(strip_tags($insight->excerpt ?: ($insight->content ?? '')), 400)) !!}</description>
    </item>
@endforeach
</channel>
</rss>
