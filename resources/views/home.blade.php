@extends('layouts.app')

@section('title', config('edulaw.site.meta_title') ?: 'Literasi, Riset, dan Edukasi Hukum | Edulaw Project')
@section('meta_description', config('edulaw.site.meta_description') ?: 'Temukan edukasi, riset, publikasi, program, dan analisis hukum yang membantu masyarakat memahami isu hukum secara jernih dan tepercaya.')
@section('canonical_url', route('home'))

@push('styles')
    @vite('resources/css/home.css')
@endpush

@section('content')
    <div class="home-hero-impact" style="--impact-mobile-rows: {{ (int) ceil(collect($credibilityStats)->count() / 2) }}">
        <x-home.hero :hero="$homeHero" :values="$homeValues" />
        <x-home.impact :stats="$credibilityStats" />
    </div>
    <x-home.latest-insights :insight="$featuredInsight" :insights="$latestInsights" />
    <x-home.opportunities :opportunities="$latestOpportunities" />
    <x-home.topics :topics="$homeTopics" />
    <div class="home-program-curation">
        <div class="section-shell home-program-curation-grid">
            <x-home.featured-editorial :insight="$featuredInsight" />
            <x-home.programs :programs="$latestPrograms" :has-active="$hasActivePrograms" />
        </div>
    </div>
    <x-home.publications :publications="$latestPublications" />
    <x-home.multimedia :featured="$homepageFeaturedMultimedia" :items="$homepageSecondaryMultimedia" />
    <x-home.about />
    <x-home.cta :block="$sharedCta" />
@endsection

@push('head')
    <x-structured-data :data="\App\Support\StructuredData::website()" />
@endpush
