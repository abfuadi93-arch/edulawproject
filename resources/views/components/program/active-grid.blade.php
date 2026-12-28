@props([
    'programs' => collect(),
    'total' => null,
    'hasActive' => true,
    'search' => '',
    'selectedSort' => 'terdekat',
    'selectedView' => 'grid',
    'archiveUrl' => null,
    'opportunitiesUrl' => null,
])

@php
    $isPaginator = is_object($programs) && method_exists($programs, 'getCollection');
    $total = $total ?? ($isPaginator ? $programs->total() : collect($programs)->count());
    $items = $isPaginator ? $programs->getCollection() : collect($programs);
    $archiveUrl = $archiveUrl ?? route('programs.archive');
    $opportunitiesUrl = $opportunitiesUrl ?? route('opportunities.index');
@endphp

@if ($hasActive)
    <x-shared.ruled-heading id="program-active-title" :note="$total.' program'">Program aktif</x-shared.ruled-heading>
    {{ $slot }}
    @if ($items->isNotEmpty())
        <div class="j-rows j-list">
            @foreach ($items as $program)
                <x-program.program-card :program="$program" />
            @endforeach
        </div>
    @else
        <div class="j-empty" data-program-empty-state>
            <h3>Tidak ada program yang sesuai dengan filter.</h3>
            <p class="j-text">Ubah kata kunci atau filter untuk melihat program lain.</p>
        </div>
    @endif
@else
    <x-shared.ruled-heading id="program-active-title">Program berikutnya</x-shared.ruled-heading>
    <div data-program-empty-state>
        <p class="j-text" style="margin-top: 0">Belum ada jadwal program berikutnya. Jelajahi dokumentasi program terdahulu atau temukan peluang lain dari Edulaw.</p>
        @if (\App\Models\ProgramSubscriber::formEnabled())
            <div class="mt-4 max-w-xl"><x-program.notify-form /></div>
        @endif
        <div class="j-actions">
            <a href="{{ $archiveUrl }}" class="channel-head-action channel-head-action-primary">Lihat Arsip Program</a>
            <a href="{{ $opportunitiesUrl }}" class="channel-head-action">Lihat Peluang</a>
        </div>
    </div>
@endif
