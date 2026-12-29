@extends('layouts.app')

@section('title', 'Pencarian Konten | Edulaw Project')
@section('meta_description', 'Cari insight, riset, publikasi, program, multimedia, dan konten hukum lain yang tersedia di situs Edulaw Project secara cepat dan mudah.')
@section('robots', 'noindex,follow')

@section('content')
@php
    $popularKeywords = [
        'Konstitusi',
        'Hak Warga Negara',
        'Regulasi Digital',
        'Hukum Acara',
        'Legal Research',
        'Beasiswa Hukum',
    ];

@endphp

<div class="journal overflow-x-clip">
    {{-- Header --}}
    <x-shared.primary-hero
        title="Temukan Konten Edulaw"
        description="Cari editorial, riset dan publikasi, program, multimedia, peluang, atau topik hukum yang tersedia di Edulaw Project."
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => '/'],
            ['label' => 'Pencarian'],
        ]"
    >
        <form method="GET" action="{{ url('/search') }}" class="channel-search" role="search">
            <input type="search" name="q" aria-label="Kata kunci pencarian" maxlength="150" value="{{ $query }}" placeholder="Cari topik, artikel, publikasi, program...">
            <button type="submit">Cari</button>
        </form>
    </x-shared.primary-hero>

    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8 j-detail">
        <div class="j-detail-main">
            @if ($query !== '')
                <section>
                    <x-shared.ruled-heading :note="count($results).' hasil ditemukan'">Hasil untuk “{{ $query }}”</x-shared.ruled-heading>
                    @if (count($results) > 0)
                        <div class="j-rows j-single">
                            @foreach ($results as $result)
                                <article class="j-row j-row-text">
                                    <div class="min-w-0">
                                        <p class="j-kicker">{{ $result['type'] }}</p>
                                        <h3><a href="{{ str_starts_with($result['url'], 'http') ? $result['url'] : url($result['url']) }}" @if (! empty($result['external'])) target="_blank" rel="noopener noreferrer" @endif>{{ typo($result['title']) }}@if (! empty($result['external'])) <span aria-hidden="true">↗</span><span class="sr-only">(membuka tab baru)</span>@endif</a></h3>
                                        <p class="j-text">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(strip_tags((string) $result['excerpt'])), 220, '…', true) }}</p>
                                        <p class="j-meta">{{ collect([$result['meta'], $result['date']])->filter()->unique()->join(' · ') }}</p>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                        <p class="j-meta mt-5">Menampilkan hingga delapan hasil dari setiap kanal.</p>
                    @else
                        <div class="j-empty">
                            <h3>Tidak ada hasil ditemukan.</h3>
                            <p>Coba gunakan kata kunci lain atau jelajahi kanal utama Edulaw Project.</p>
                        </div>
                    @endif
                </section>
            @endif

            <section>
                <x-shared.ruled-heading>Contoh kata kunci</x-shared.ruled-heading>
                <p class="j-tags">
                    @foreach ($popularKeywords as $keyword)
                        <a href="{{ url('/search') }}?q={{ urlencode($keyword) }}" class="py-1.5 hover:underline">{{ $keyword }}</a>
                    @endforeach
                </p>
            </section>
        </div>

        <aside class="j-detail-aside">
            <nav aria-label="Kanal utama Edulaw">
                <x-shared.ruled-heading>Jelajahi kanal</x-shared.ruled-heading>
                <ul class="j-toc">
                    @foreach (['Program' => '/program', 'Editorial' => '/insight', 'Riset & Publikasi' => '/riset-publikasi', 'Peluang' => '/opportunities', 'Multimedia' => '/multimedia'] as $label => $path)
                        <li><a href="{{ url($path) }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <section>
                <x-shared.ruled-heading>Belum menemukan?</x-shared.ruled-heading>
                <p class="j-text">Sampaikan pertanyaan atau kebutuhan informasi melalui halaman kontak.</p>
                <div class="j-actions"><a href="{{ url('/kontak') }}" class="channel-head-action">Hubungi Kami</a></div>
            </section>
        </aside>
    </div>
</div>
@endsection
