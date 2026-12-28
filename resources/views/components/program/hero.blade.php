@props([
    'stats' => [],
])

@php
    $homeUrl = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
@endphp

<x-shared.primary-hero
    title="Program Edulaw"
    description="Program Edulaw Project dirancang sebagai ruang belajar, diskusi, riset, dan kolaborasi untuk memperkuat literasi hukum publik yang setara, relevan, dan berdampak."
    :breadcrumbs="[
        ['label' => 'Beranda', 'url' => $homeUrl],
        ['label' => 'Program'],
    ]"
    :stats="$stats"
    panel-label="Statistik Program"
/>
