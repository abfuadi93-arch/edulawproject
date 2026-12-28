@extends('layouts.app')

@section('title', config('edulaw.site.meta_title') ?: 'Literasi, Riset, dan Edukasi Hukum | Edulaw Project')
@section('meta_description', config('edulaw.site.meta_description') ?: 'Temukan edukasi, riset, publikasi, program, dan analisis hukum yang membantu masyarakat memahami isu hukum secara jernih dan tepercaya.')
@section('canonical_url', route('home'))

@push('styles')
    @vite('resources/css/home.css')
@endpush

@section('content')
    <x-home.opening :hero="$homeHero" :lead="$leadInsight" :is-pick="$leadIsPick" :latest="$latestInsights" />
    @if ($homeFields->isNotEmpty())
        <x-home.fields :fields="$homeFields" />
    @endif
    <x-home.channels
        :publications="$latestPublications"
        :programs="$latestPrograms"
        :has-active="$hasActivePrograms"
        :video="$homepageFeaturedMultimedia"
        :opportunities="$latestOpportunities"
    />
    <x-home.closing :stats="$credibilityStats" :block="$sharedCta" />
@endsection

@push('head')
    <x-structured-data :data="\App\Support\StructuredData::website()" />
@endpush
