@extends('layouts.app')

@section('title', config('edulaw.site.meta_title') ?: 'Literasi, Riset, dan Edukasi Hukum | Edulaw Project')
@section('meta_description', config('edulaw.site.meta_description') ?: 'Temukan edukasi, riset, publikasi, program, dan analisis hukum yang membantu masyarakat memahami isu hukum secara jernih dan tepercaya.')
@section('canonical_url', route('home'))

@push('styles')
    @vite('resources/css/home.css')
@endpush

@section('content')
    <x-home.opening
        :hero="$homeHero"
        :lead="$leadInsight"
        :companions="$companionInsights"
        :popular="$popularInsights"
        :has-popular="$hasPopularInsights"
        :topics="$homeTopics"
    />
    <x-home.band :programs="$latestPrograms" :has-active="$hasActivePrograms" :video="$homepageFeaturedMultimedia" />
    <x-home.listings :opportunities="$latestOpportunities" :publications="$latestPublications" />
    <x-home.closing :stats="$credibilityStats" :block="$sharedCta" />
@endsection

@push('head')
    <x-structured-data :data="\App\Support\StructuredData::website()" />
@endpush
