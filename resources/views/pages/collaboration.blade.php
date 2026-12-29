@extends('layouts.app')

@section('title', 'Kolaborasi Hukum dan Riset | Edulaw Project')
@section('meta_description', 'Jalin kolaborasi bersama Edulaw Project untuk riset, publikasi, edukasi, program, dan kegiatan hukum yang memberi dampak bagi masyarakat.')

@section('content')
@php
    $collaborationScopes = [
        [
            'title' => 'Program Edukasi',
            'description' => 'Kerja sama kelas, pelatihan, diskusi, atau program literasi hukum untuk kampus, komunitas, dan lembaga.',
        ],
        [
            'title' => 'Diskusi Publik',
            'description' => 'Kolaborasi forum, seminar, webinar, dan ruang dialog mengenai isu hukum, konstitusi, dan kebijakan publik.',
        ],
        [
            'title' => 'Riset & Publikasi',
            'description' => 'Pengembangan kajian, policy brief, publikasi digital, dan diseminasi pengetahuan hukum.',
        ],
        [
            'title' => 'Kampanye Literasi',
            'description' => 'Produksi konten edukatif, multimedia, dan kampanye publik untuk memperluas pemahaman hukum masyarakat.',
        ],
    ];

    $steps = [
        [
            'title' => 'Sampaikan Usulan',
            'description' => 'Isi formulir kolaborasi dengan informasi singkat mengenai instansi, kebutuhan, dan bentuk kerja sama yang diharapkan.',
        ],
        [
            'title' => 'Diskusi Kebutuhan',
            'description' => 'Tim Edulaw Project akan meninjau usulan dan menghubungi Anda untuk memahami konteks, tujuan, serta kebutuhan program.',
        ],
        [
            'title' => 'Rancang Kegiatan',
            'description' => 'Konsep kolaborasi disusun bersama agar sesuai dengan sasaran peserta, format kegiatan, dan dampak yang diharapkan.',
        ],
        [
            'title' => 'Pelaksanaan',
            'description' => 'Program dijalankan secara kolaboratif dengan dokumentasi, publikasi, dan evaluasi sesuai kebutuhan kerja sama.',
        ],
    ];

@endphp

<div class="journal overflow-x-clip">
    {{-- Hero --}}
    <x-shared.primary-hero
        title="Bangun Literasi Hukum Bersama Edulaw Project"
        description="Edulaw Project membuka ruang kerja sama dengan kampus, komunitas, lembaga, organisasi mahasiswa, pusat studi, dan mitra strategis untuk mengembangkan edukasi hukum yang inklusif, relevan, dan berdampak."
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => '/'],
            ['label' => 'Kolaborasi'],
        ]"
        panel-label="Aksi kolaborasi"
    >
        <a href="#form-kolaborasi" class="channel-head-action channel-head-action-primary">Ajukan Kolaborasi</a>
        <a href="{{ url('/program') }}" class="channel-head-action">Lihat Program</a>
    </x-shared.primary-hero>

    <section class="j-section">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <x-shared.ruled-heading>Bentuk kolaborasi</x-shared.ruled-heading>
            <div class="j-points">
                @foreach ($collaborationScopes as $scope)
                    <article>
                        <h3>{{ $scope['title'] }}</h3>
                        <p class="j-text">{{ $scope['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="j-section j-tint">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <x-shared.ruled-heading>Alur kolaborasi</x-shared.ruled-heading>
            <ol class="j-points">
                @foreach ($steps as $step)
                    <li>
                        <span class="j-year" aria-hidden="true">{{ $loop->iteration }}</span>
                        <h3 class="mt-2">{{ $step['title'] }}</h3>
                        <p class="j-text">{{ $step['description'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section id="form-kolaborasi" class="scroll-mt-20">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8 j-detail">
            <div class="j-detail-main"><x-forms.collaboration-form /></div>
            <aside class="j-detail-aside">
                <section>
                    <x-shared.ruled-heading>Setelah usulan dikirim</x-shared.ruled-heading>
                    <p class="j-text">Tim Edulaw Project akan meninjau usulan dan menghubungi Anda melalui kontak yang tersedia.</p>
                    <p class="j-text">Untuk pertanyaan singkat, <a href="https://wa.me/6281529927677" target="_blank" rel="noopener noreferrer" class="font-bold text-brand-navy underline underline-offset-4">hubungi kami via WhatsApp</a>.</p>
                </section>
            </aside>
        </div>
    </section>

    {{-- Closing CTA --}}
    <x-shared.cta-collaboration
        eyebrow="Langkah Berikutnya"
        title="Mari susun format kolaborasi yang paling tepat."
        title-class="lg:whitespace-nowrap"
        body="Ceritakan kebutuhan, sasaran peserta, dan bentuk kegiatan yang Anda bayangkan agar Edulaw dapat menyiapkan respons yang relevan."
        :primary-url="route('collaboration.index').'#form-kolaborasi'"
        primary-label="Isi Form Kolaborasi"
        :secondary-url="route('contact.index')"
        secondary-label="Hubungi Kami"
    />
</div>
@endsection
