@props([
    'articleCount' => 0,
    'categoryCount' => 0,
])

<x-shared.primary-hero
    title="Gagasan Hukum untuk Ruang Publik"
    description="Editorial Edulaw menghadirkan analisis hukum, regulasi, dan kebijakan publik yang jernih untuk memperluas pemahaman bersama."
    :breadcrumbs="[
        ['label' => 'Beranda', 'url' => route('home')],
        ['label' => 'Editorial'],
    ]"
    :stats="[
        ['value' => number_format((int) $articleCount, 0, ',', '.'), 'label' => 'Artikel Terbit'],
        ['value' => number_format((int) $categoryCount, 0, ',', '.'), 'label' => 'Bidang Hukum'],
    ]"
    panel-label="Statistik Editorial"
/>
