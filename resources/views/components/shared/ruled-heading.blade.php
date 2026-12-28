@props(['id' => null, 'url' => null, 'link' => null, 'note' => null, 'external' => false])

<h2 @if ($id) id="{{ $id }}" @endif {{ $attributes->class('j-heading') }}>
    <span>{{ $slot }}</span>
    @if ($url)
        <a href="{{ $url }}" @if ($external) target="_blank" rel="noopener noreferrer" aria-label="{{ $link }} (membuka tab baru)" @endif>{{ $link }} {{ $external ? '↗' : '→' }}</a>
    @elseif ($note)
        <small>{{ $note }}</small>
    @endif
</h2>
