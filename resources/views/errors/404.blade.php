@extends('layouts.app')

@section('title', 'Halaman Tidak Ditemukan | Edulaw Project')
@section('meta_description', 'Halaman yang Anda cari tidak ditemukan. Kembali ke Edulaw Project untuk menjelajahi editorial, riset, publikasi, dan program hukum.')
@section('robots', 'noindex,nofollow')

@section('content')
@php
    $quickLinks = [
        [
            'title' => 'Editorial',
            'description' => 'Analisis hukum dan pembaruan isu publik.',
            'url' => route('insights.index'),
        ],
        [
            'title' => 'Riset & Publikasi',
            'description' => 'Kajian, artikel jurnal, dan buku digital.',
            'url' => route('publications.index'),
        ],
        [
            'title' => 'Program',
            'description' => 'Kelas, diskusi, dan pelatihan hukum.',
            'url' => route('programs.index'),
        ],
        [
            'title' => 'Peluang',
            'description' => 'Peluang pengembangan yang masih tersedia.',
            'url' => route('opportunities.index'),
        ],
    ];
@endphp

<div class="journal overflow-x-clip">
    <x-shared.primary-hero
        title="Halaman tidak ditemukan"
        description="Alamat yang Anda buka tidak tersedia, telah dipindahkan, atau mungkin belum tepat."
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Galat 404'],
        ]"
    >
        <form method="GET" action="{{ route('search.index') }}" class="channel-search" role="search">
            <input type="search" name="q" aria-label="Kata kunci pencarian" maxlength="150" placeholder="Cari topik, artikel, publikasi, program...">
            <button type="submit">Cari</button>
        </form>
    </x-shared.primary-hero>

    <nav class="j-section" aria-label="Kanal utama Edulaw">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <x-shared.ruled-heading :url="route('home')" link="Kembali ke Beranda">Jelajahi kanal</x-shared.ruled-heading>
            <div class="j-points">
                @foreach ($quickLinks as $link)
                    <div>
                        <h3><a href="{{ $link['url'] }}" class="hover:underline">{{ $link['title'] }}</a></h3>
                        <p class="j-text">{{ $link['description'] }}</p>
                    </div>
                @endforeach
            </div>
            <p class="j-text" style="margin-top: 32px">Masih membutuhkan bantuan? <a href="{{ route('contact.index') }}" class="font-bold text-brand-navy underline underline-offset-4">Hubungi Edulaw</a>.</p>
        </div>
    </nav>
</div>
@endsection
