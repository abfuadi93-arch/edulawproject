@props(['person', 'profile' => null, 'role'])

@php
    $hasProfile = $profile && filled($profile->slug);
    $description = $person['interest_text'] ?: ($person['organization_position'] ?? $person['position'] ?? $role);
    // Nama panggilan diberi warna merah pekat.
    $callName = preg_quote(e($person['call_name'] ?? ''), '/');
    $displayName = $callName === '' ? e($person['name']) : preg_replace('/\b'.$callName.'\b/u', '<span class="j-call-name">$0</span>', e($person['name']), 1);
@endphp

<article class="j-card">
    @if ($hasProfile)<a href="{{ route('profiles.show', $profile->slug) }}" aria-label="Lihat profil {{ $person['name'] }}">@endif
        <div class="j-photo aspect-square">
            <x-responsive-image :src="$person['photo']" :alt="$person['name']" loading="lazy" style="object-position: top" onerror="this.onerror=null;this.removeAttribute('srcset');this.src='{{ asset('images/logo/icon-bg.png') }}'" :widths="[160, 240, 320, 480]" sizes="(min-width: 1024px) 160px, 45vw" />
        </div>
        <h3>{!! $displayName !!}</h3>
        <p class="j-meta"><strong>{{ $role }}</strong></p>
        @if (filled($person['organization_position'] ?? null) && $person['organization_position'] !== $role)
            <p class="j-meta">{{ $person['organization_position'] }}</p>
        @endif
        @if ($description !== $role)<p class="j-meta">{{ $description }}</p>@endif
    @if ($hasProfile)</a>@endif
</article>
