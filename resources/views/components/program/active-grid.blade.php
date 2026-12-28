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

<section class="min-w-0" aria-labelledby="program-active-title">
    @if ($hasActive)
        <x-program.toolbar
            :total="$total"
            :search="$search"
            :selected-sort="$selectedSort"
            :selected-view="$selectedView"
        />
    @endif

    @if ($items->isNotEmpty())
        <div @class([
            'grid gap-5',
            'md:grid-cols-1' => $items->count() === 1 || $selectedView === 'list',
            'sm:grid-cols-2 lg:grid-cols-4' => $items->count() > 1 && $selectedView !== 'list',
        ])>
            @foreach ($items as $program)
                <x-program.program-card :program="$program" />
            @endforeach
        </div>
    @else
        <div class="flex flex-col gap-4 rounded-2xl border border-[#dce5e3] bg-white p-5 sm:p-6 lg:flex-row lg:items-center lg:justify-between lg:gap-8" data-program-empty-state>
            <div class="flex min-w-0 items-start gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-full bg-[#eaf2ff] text-brand-navy" aria-hidden="true">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none">
                        <path d="M8 2v3m8-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13H4V6a1 1 0 0 1 1-1Zm10 10 4 4m0-4-4 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    @if ($hasActive)
                        <h2 class="type-role-subheading text-lg font-bold tracking-normal text-brand-navy">Tidak ada program yang sesuai dengan filter.</h2>
                        <p class="mt-1 text-sm leading-normal text-slate-600">Ubah kata kunci atau filter untuk melihat program lain.</p>
                    @else
                        <h2 id="program-active-title" class="type-role-subheading text-lg font-bold tracking-normal text-brand-navy">Belum ada jadwal program berikutnya.</h2>
                        <p class="mt-1 text-sm leading-normal text-slate-600">Jelajahi dokumentasi program terdahulu atau temukan peluang lain dari Edulaw.</p>
                        @if (\App\Models\ProgramSubscriber::formEnabled())
                            <div class="mt-4 max-w-xl"><x-program.notify-form /></div>
                        @endif
                    @endif
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap gap-3">
                <a href="{{ $archiveUrl }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-navy px-5 text-sm font-bold text-white transition hover:bg-[#102B4B]">Lihat Program Arsip →</a>
                <a href="{{ $opportunitiesUrl }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-brand-navy/20 bg-white px-5 text-sm font-bold text-brand-navy transition hover:border-brand-navy">Lihat Peluang →</a>
            </div>
        </div>
    @endif
</section>
