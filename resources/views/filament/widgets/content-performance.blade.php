<x-filament-widgets::widget>
    <section class="edulaw-admin-card">
        <header class="edulaw-performance-panel-header">
            <div class="flex items-start gap-3">
                <span class="edulaw-performance-panel-icon bg-emerald-50 text-emerald-700">
                    <x-filament::icon icon="heroicon-o-presentation-chart-line" class="h-5 w-5" />
                </span>
                <div>
                    <p class="text-sm font-black text-slate-950">Publikasi & Program Teratas</p>
                    <p class="mt-1 text-xs leading-5 edulaw-admin-muted">
                        Berdasarkan unduhan dan kunjungan 30 hari terakhir.
                    </p>
                </div>
            </div>
            <span class="edulaw-performance-period">30 hari</span>
        </header>

        <div class="grid gap-x-10 sm:grid-cols-2">
            @foreach ($items as $item)
                <div class="border-b border-slate-200 py-4">
                    <p class="edulaw-ranked-meta">{{ $item['label'] }}</p>
                    @if ($item['url'])
                        <a href="{{ $item['url'] }}" target="_blank" rel="noopener" class="edulaw-ranked-title mt-1 block">{{ $item['title'] }}</a>
                    @else
                        <p class="edulaw-ranked-title mt-1">{{ $item['title'] }}</p>
                    @endif
                    <p class="edulaw-ranked-metric">{{ $item['metric'] }}</p>
                </div>
            @endforeach
        </div>
    </section>
</x-filament-widgets::widget>
