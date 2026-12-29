<?php

use App\Models\Author;

test('kepala halaman publik seragam, terang, dan tanpa gambar latar', function () {
    $author = Author::query()->create(['name' => 'Penulis Uji', 'slug' => 'penulis-uji', 'position' => 'Peneliti', 'is_active' => true]);
    $pages = [
        [route('programs.index'), 'Program', 'Program Edulaw Project dirancang sebagai ruang belajar'],
        [route('programs.archive'), 'Arsip Program', 'Dokumentasi seluruh program'],
        [route('insights.index'), 'Editorial', 'Editorial Edulaw menghadirkan analisis hukum'],
        [route('insights.categories.show', 'legal-101'), 'Legal 101', 'Panduan dasar hukum'],
        [route('publications.index'), 'Riset & Publikasi', 'Kumpulan artikel jurnal karya tim Edulaw Project'],
        [route('opportunities.index'), 'Peluang', 'Temukan beasiswa, magang, fellowship'],
        [route('multimedia.index'), 'Multimedia', 'Video, Shorts/Reels, dan dokumentasi kegiatan'],
        [route('about'), 'Tentang', 'Edulaw Project adalah ruang belajar'],
        [route('collaboration.index'), 'Kolaborasi', 'Edulaw Project membuka ruang kerja sama'],
        [route('contact.index'), 'Kontak', 'Sampaikan pertanyaan, kebutuhan informasi'],
        [route('terms'), 'Syarat & Ketentuan', 'Ketentuan penggunaan website Edulaw Project'],
        [route('privacy'), 'Kebijakan Privasi', 'Cara Edulaw Project mengelola'],
        [route('search.index'), 'Pencarian', 'Cari editorial, riset dan publikasi'],
        [route('profiles.show', $author->slug), 'Penulis Uji', 'Peneliti'],
    ];

    foreach ($pages as [$url, $breadcrumb, $descriptionExcerpt]) {
        $document = new DOMDocument;
        @$document->loadHTML($this->get($url)->assertOk()->getContent());
        $xpath = new DOMXPath($document);
        $heads = $xpath->query('//header[@data-channel-head]');

        expect($heads->length)->toBe(1, $url)
            ->and($xpath->query('.//h1', $heads->item(0))->length)->toBe(1, $url)
            ->and($document->getElementsByTagName('h1')->length)->toBe(1, $url)
            ->and($xpath->query('.//img', $heads->item(0))->length)->toBe(0, $url)
            ->and($xpath->query('.//nav[@aria-label="Breadcrumb"]', $heads->item(0))->item(0)->textContent)->toContain('Beranda')->toContain($breadcrumb)
            ->and($heads->item(0)->textContent)->toContain($descriptionExcerpt);
    }
});

test('halaman kanal memakai lebar dan padding horizontal body yang seragam', function () {
    $pages = [
        route('programs.index'),
        route('insights.index'),
        route('publications.index'),
        route('opportunities.index'),
        route('multimedia.index'),
    ];

    foreach ($pages as $url) {
        $html = $this->get($url)->assertOk()->getContent();
        $document = new DOMDocument;
        @$document->loadHTML($html);
        $xpath = new DOMXPath($document);
        $standardContainers = $xpath->query(
            '//*[contains(concat(" ", normalize-space(@class), " "), " max-w-7xl ")'
            .' and contains(concat(" ", normalize-space(@class), " "), " px-5 ")'
            .' and contains(concat(" ", normalize-space(@class), " "), " sm:px-6 ")'
            .' and contains(concat(" ", normalize-space(@class), " "), " lg:px-8 ")]'
        );

        expect($standardContainers->length)->toBeGreaterThanOrEqual(2);
    }
});

test('halaman kanal memakai judul bagian bergaris yang sama', function () {
    foreach (['programs.index', 'insights.index', 'publications.index', 'opportunities.index', 'multimedia.index', 'about'] as $route) {
        $html = $this->get(route($route))->assertOk()->getContent();

        expect($html)->toContain('class="journal')
            ->toContain('j-heading')
            ->not->toContain('channel-feature-card')
            ->not->toContain('shared-cta-panel');
    }
});

test('ajakan kolaborasi hanya tampil di halaman yang dikunjungi calon mitra', function () {
    foreach (['about', 'programs.index', 'publications.index', 'opportunities.index'] as $route) {
        $this->get(route($route))->assertOk()->assertSee('shared-cta-section', false);
    }

    foreach (['insights.index', 'multimedia.index', 'contact.index', 'collaboration.index'] as $route) {
        $this->get(route($route))->assertOk()->assertDontSee('shared-cta-section', false);
    }
});
