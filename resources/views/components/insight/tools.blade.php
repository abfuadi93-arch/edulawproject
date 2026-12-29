@props(['title', 'url'])

@php
    $icon = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
    $encodedUrl = rawurlencode($url);
    $encodedTitle = rawurlencode(trim($title));
    $domain = parse_url($url, PHP_URL_HOST);
@endphp

<div class="article-tools" role="group" aria-label="Alat baca" data-article-tools>
    <button type="button" data-listen aria-label="Dengarkan" hidden>
        <svg {!! $icon !!}><path d="M4 14v-2a8 8 0 0 1 16 0v2M4 14h3v6H5a1 1 0 0 1-1-1zM20 14h-3v6h2a1 1 0 0 0 1-1z"/></svg>
        <span>Dengarkan</span>
    </button>

    <details data-popover data-text-size hidden>
        <summary aria-label="Ukuran huruf"><b aria-hidden="true">Aa</b><span>Ukuran huruf</span></summary>
        <div class="article-tools-menu" role="group" aria-label="Pilih ukuran huruf">
            @foreach (['kecil' => 'Kecil', 'sedang' => 'Sedang', 'besar' => 'Besar', 'terbesar' => 'Sangat besar'] as $size => $label)
                <button type="button" data-size="{{ $size }}" aria-pressed="{{ $size === 'sedang' ? 'true' : 'false' }}">{{ $label }}</button>
            @endforeach
        </div>
    </details>

    <details data-popover>
        <summary aria-label="Bagikan"><svg {!! $icon !!}><path d="M12 15V4M8 7.5 12 4l4 3.5M5 12v7a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-7"/></svg><span>Bagikan</span></summary>
        <div class="article-tools-menu">
            <a href="https://wa.me/?text={{ $encodedTitle }}%20{{ $encodedUrl }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
            <a href="https://x.com/intent/post?text={{ $encodedTitle }}&amp;url={{ $encodedUrl }}" target="_blank" rel="noopener noreferrer">X</a>
            <a href="https://www.facebook.com/sharer/sharer.php?u={{ $encodedUrl }}" target="_blank" rel="noopener noreferrer">Facebook</a>
            <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ $encodedUrl }}" target="_blank" rel="noopener noreferrer">LinkedIn</a>
            <button type="button" data-copy-link="{{ $url }}" hidden><span role="status">Salin tautan</span></button>
        </div>
    </details>

    <button type="button" data-print aria-label="Cetak atau simpan PDF" hidden>
        <svg {!! $icon !!}><path d="M7 9V4h10v5M7 17H4v-7h16v7h-3M7 14h10v6H7z"/></svg>
        <span>Cetak / PDF</span>
    </button>

    <a class="article-tools-google" href="https://www.google.com/preferences/favorites?q={{ $domain }}" target="_blank" rel="noopener noreferrer" aria-label="Favoritkan di Google">
        <svg {!! $icon !!}><path d="m12 4 2.4 5 5.6.7-4.1 3.8 1.1 5.5-5-2.8L7 19l1.1-5.5L4 9.7 9.6 9z"/></svg>
        <span class="article-tools-long">Favoritkan di Google</span>
        <span class="article-tools-short" aria-hidden="true">Favorit Google</span>
    </a>
</div>
<p class="article-tools-note" role="status" data-listen-note hidden></p>
