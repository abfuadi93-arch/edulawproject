@extends('layouts.app')

@section('title', 'Kontak dan Informasi | Edulaw Project')
@section('meta_description', 'Hubungi Edulaw Project untuk pertanyaan, informasi program, kerja sama riset, publikasi, media, dan kebutuhan kolaborasi di bidang hukum.')

@section('content')
@php
    $contactChannels = [
        [
            'title' => 'Email',
            'description' => 'Untuk pertanyaan umum, kerja sama, publikasi, dan komunikasi resmi.',
            'value' => config('edulaw.contact.email'),
            'url' => 'mailto:'.config('edulaw.contact.email'),
            'label' => 'Kirim Email',
            'icon' => 'mail',
        ],
        [
            'title' => 'WhatsApp',
            'description' => 'Untuk komunikasi cepat terkait program, kolaborasi, atau informasi kegiatan.',
            'value' => '+62 815-2992-7677',
            'url' => 'https://wa.me/6281529927677',
            'label' => 'Chat WhatsApp',
            'icon' => 'phone',
        ],
        [
            'title' => 'Instagram',
            'description' => 'Ikuti pembaruan konten, dokumentasi, dan informasi kegiatan Edulaw Project.',
            'value' => '@edulaw.project',
            'url' => 'https://www.instagram.com/edulaw.project',
            'label' => 'Buka Instagram',
            'icon' => 'social',
        ],
    ];

    $faqItems = [
        [
            'question' => 'Apakah Edulaw Project menerima kerja sama kegiatan?',
            'answer' => 'Ya. Edulaw Project terbuka untuk kerja sama program edukasi, diskusi publik, riset, publikasi, pelatihan, dan kampanye literasi hukum.',
        ],
        [
            'question' => 'Apakah saya bisa menghubungi Edulaw untuk informasi program?',
            'answer' => 'Bisa. Silakan gunakan formulir kontak atau WhatsApp untuk menanyakan informasi program yang tersedia.',
        ],
        [
            'question' => 'Apakah Edulaw menerima pengiriman artikel dari publik?',
            'answer' => 'Untuk saat ini, konten website disusun dan dikurasi oleh Edulaw Project. Kanal kontak dapat digunakan untuk kerja sama atau kolaborasi kelembagaan.',
        ],
        [
            'question' => 'Berapa lama pesan akan direspons?',
            'answer' => 'Pesan akan ditinjau dan direspons sesuai ketersediaan pengelola Edulaw Project. Untuk kebutuhan cepat, gunakan kanal WhatsApp.',
        ],
    ];
@endphp

<div class="journal overflow-x-clip">
    {{-- Hero --}}
    <x-shared.primary-hero
        title="Terhubung dengan Edulaw Project"
        description="Sampaikan pertanyaan, kebutuhan informasi, usulan kerja sama, atau komunikasi lainnya melalui kanal resmi Edulaw Project."
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => '/'],
            ['label' => 'Kontak'],
        ]"
        panel-label="Aksi kontak"
    >
        <a href="#form-kontak" class="channel-head-action channel-head-action-primary">Kirim Pesan</a>
        <a href="{{ url('/kolaborasi') }}" class="channel-head-action">Ajukan Kolaborasi</a>
    </x-shared.primary-hero>

    <section id="form-kontak" class="scroll-mt-20">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8 j-detail">
            <div class="j-detail-main"><x-forms.contact-form /></div>
            <aside class="j-detail-aside j-detail-first">
                <section>
                    <x-shared.ruled-heading>Kanal resmi</x-shared.ruled-heading>
                    <div>
                        @foreach ($contactChannels as $channel)
                            @if ($channel['icon'] === 'mail')
                                <!--email_off-->
                            @endif
                            <article class="j-channel">
                                <h3>{{ $channel['title'] }}</h3>
                                <a href="{{ $channel['url'] }}" @if (str_starts_with($channel['url'], 'http')) target="_blank" rel="noopener noreferrer" @endif aria-label="{{ $channel['label'] }}: {{ $channel['value'] }}">{{ $channel['value'] }}</a>
                                <p class="j-meta">{{ $channel['description'] }}</p>
                            </article>
                            @if ($channel['icon'] === 'mail')
                                <!--/email_off-->
                            @endif
                        @endforeach
                    </div>
                </section>
            </aside>
        </div>
    </section>

    <section class="j-section" style="padding-top: 0">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <x-shared.ruled-heading>Pertanyaan umum</x-shared.ruled-heading>
            <div class="j-points" style="--points: 2">
                @foreach ($faqItems as $item)
                    <article>
                        <h3>{{ $item['question'] }}</h3>
                        <p class="j-text">{{ $item['answer'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Closing CTA --}}
    <x-shared.cta-collaboration
        eyebrow="Mulai Kolaborasi"
        title="Sudah siap merancang agenda bersama Edulaw?"
        body="Jika kebutuhan Anda sudah jelas, lanjutkan ke formulir kolaborasi agar tim kami dapat menindaklanjuti dengan konteks yang lengkap."
        :primary-url="route('collaboration.index')"
        primary-label="Ajukan Kolaborasi"
        :secondary-url="route('programs.index')"
        secondary-label="Lihat Program"
    />
</div>
@endsection
