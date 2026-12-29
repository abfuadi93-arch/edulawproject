<x-filament-widgets::widget>
    <section class="edulaw-admin-card">
        <header class="edulaw-performance-panel-header">
            <div class="flex items-start gap-3">
                <span class="edulaw-performance-panel-icon bg-emerald-50 text-emerald-700">
                    <x-filament::icon icon="heroicon-o-arrow-trending-up" class="h-5 w-5" />
                </span>
                <div>
                    <p class="text-sm font-black text-slate-950">Artikel Populer</p>
                    <p class="mt-1 text-xs leading-5 edulaw-admin-muted">
                        Berdasarkan kunjungan pada {{ $periodLabel }}.
                    </p>
                </div>
            </div>
            <span class="edulaw-performance-period">5 teratas</span>
        </header>

        @if ($items->isEmpty())
            <div class="flex items-center gap-3 p-5">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700">
                    <x-filament::icon icon="heroicon-o-chart-bar" class="h-5 w-5" />
                </span>
                <div>
                    <p class="text-sm font-black text-slate-950">Data kunjungan belum tersedia.</p>
                    <p class="mt-0.5 text-xs edulaw-admin-muted">Artikel tampil setelah menerima kunjungan publik yang valid.</p>
                </div>
            </div>
        @else
            <ol class="edulaw-ranked-list">
                @foreach ($items as $item)
                    <li>
                        <div class="min-w-0">
                            <a href="{{ $item['editUrl'] }}" class="edulaw-ranked-title">{{ $item['title'] }}</a>
                            <p class="edulaw-ranked-meta">
                                {{ $item['category'] }} · {{ $item['published'] }}
                                @if ($item['publicUrl'])
                                    · <a href="{{ $item['publicUrl'] }}" target="_blank" rel="noopener">Lihat di situs</a>
                                @endif
                            </p>
                        </div>
                        <p class="edulaw-ranked-value">{{ $item['viewsLabel'] }}<span>kunjungan</span></p>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
</x-filament-widgets::widget>
