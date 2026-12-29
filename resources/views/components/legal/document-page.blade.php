@props([
    'title',
    'description',
    'updatedAt',
    'summaryItems' => [],
    'sections' => [],
    'asideEyebrow' => 'Pertanyaan?',
    'asideTitle' => 'Hubungi Edulaw Project.',
    'asideBody' => 'Sampaikan pertanyaan melalui kanal resmi Edulaw Project.',
])

<div class="journal overflow-x-clip">
    <x-shared.primary-hero
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => $title],
        ]"
        panel-label="Informasi dokumen"
    >
        <p class="channel-head-note">Terakhir diperbarui {{ $updatedAt }}</p>
    </x-shared.primary-hero>

    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8 j-detail">
        <article class="j-detail-main">
            <section aria-label="Ringkasan {{ $title }}">
                <x-shared.ruled-heading>Pokok-pokoknya</x-shared.ruled-heading>
                <ol class="j-numbered">
                    @foreach ($summaryItems as $item)
                        <li><span aria-hidden="true">{{ $loop->iteration }}</span><p><strong>{{ $item['title'] }}.</strong> {{ $item['description'] }}</p></li>
                    @endforeach
                </ol>
            </section>

            @foreach ($sections as $sectionIndex => $section)
                <section id="bagian-{{ $sectionIndex + 1 }}" class="scroll-mt-24">
                    <x-shared.ruled-heading>{{ $section['title'] }}</x-shared.ruled-heading>
                    <div class="edulaw-readable j-body">
                        @foreach ($section['content'] as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                        @if (isset($section['link']))
                            <p><a class="font-semibold underline underline-offset-4" href="{{ $section['link']['url'] }}">{{ $section['link']['label'] }}</a></p>
                        @endif
                    </div>
                </section>
            @endforeach
        </article>

        <aside class="j-detail-aside">
            <nav class="max-lg:hidden" aria-label="Daftar bagian {{ $title }}">
                <x-shared.ruled-heading>Daftar bagian</x-shared.ruled-heading>
                <ol class="j-toc">
                    @foreach ($sections as $sectionIndex => $section)
                        <li><a href="#bagian-{{ $sectionIndex + 1 }}">{{ $section['title'] }}</a></li>
                    @endforeach
                </ol>
            </nav>
            <section>
                <x-shared.ruled-heading>{{ $asideTitle }}</x-shared.ruled-heading>
                <p class="j-text">{{ $asideBody }}</p>
                <div class="j-actions"><a href="{{ route('contact.index') }}" class="channel-head-action">Hubungi Kami</a></div>
            </section>
        </aside>
    </div>
</div>
