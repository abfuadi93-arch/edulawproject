<x-filament-widgets::widget>
    <section class="edulaw-admin-card">
        <header class="edulaw-performance-panel-header">
            <div class="flex items-start gap-3">
                <span class="edulaw-performance-panel-icon bg-blue-50 text-blue-700">
                    <x-filament::icon icon="heroicon-o-chart-bar-square" class="h-5 w-5" />
                </span>
                <div>
                    <p class="text-sm font-black text-slate-950">{{ $title }}</p>
                    <p class="mt-1 text-xs leading-5 edulaw-admin-muted">
                        {{ $description }}
                    </p>
                </div>
            </div>
            <span class="edulaw-performance-period">30 hari terakhir</span>
        </header>

        <div class="edulaw-traffic">
            <div class="edulaw-traffic-stats">
                @foreach ($stats as $stat)
                    <div>
                        <p class="edulaw-figure">{{ $stat['value'] }}</p>
                        <p class="edulaw-figure-label">{{ $stat['label'] }}</p>
                    </div>
                @endforeach
            </div>

            <article class="edulaw-traffic-chart">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-black text-slate-950">{{ $trendTitle }}</p>
                        <div class="mt-2 flex items-center gap-4 text-xs font-bold text-slate-500">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-4 rounded-sm edulaw-legend-bar"></span>
                                Halaman dibuka
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-0.5 w-5 edulaw-legend-line"></span>
                                Pengunjung
                            </span>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-600">
                        <span class="sr-only">Periode grafik kunjungan</span>
                        <select
                            wire:model.live="trafficPeriod"
                            class="rounded-lg border border-slate-200 bg-white py-2 pl-3 pr-8 text-xs font-bold text-slate-700 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        >
                            <option value="week">Mingguan</option>
                            <option value="month">Bulanan</option>
                        </select>
                    </label>
                </div>

                <div
                    class="overflow-x-auto"
                    wire:loading.class="opacity-60"
                    wire:target="trafficPeriod"
                >
                    <svg
                        viewBox="0 0 {{ $chartWidth }} 260"
                        class="h-[260px] w-full"
                        style="min-width: 34rem"
                        role="img"
                        aria-label="{{ $trendTitle }}: batang menunjukkan halaman dibuka dan garis menunjukkan pengunjung"
                    >
                        <defs>
                            <linearGradient id="trafficBarGradient" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#1f3c69" />
                                <stop offset="100%" stop-color="#1f3c69" />
                            </linearGradient>
                        </defs>

                        @foreach ([50, 90, 130, 170, 210] as $gridY)
                            <line
                                x1="20"
                                y1="{{ $gridY }}"
                                x2="{{ $chartWidth - 20 }}"
                                y2="{{ $gridY }}"
                                stroke="#e2e8f0"
                                stroke-width="1"
                                stroke-dasharray="4 5"
                            />
                        @endforeach

                        @foreach ($chartSeries as $point)
                            <rect
                                x="{{ $point['x'] - 22 }}"
                                y="{{ $point['viewsY'] }}"
                                width="44"
                                height="{{ $point['viewsHeight'] }}"
                                rx="3"
                                fill="url(#trafficBarGradient)"
                            />
                            <text
                                x="{{ $point['x'] - 13 }}"
                                y="{{ max(24, $point['viewsY'] - 9) }}"
                                text-anchor="middle"
                                fill="#1f3c69"
                                font-size="15"
                                font-weight="800"
                            >{{ $point['views'] }}</text>
                        @endforeach

                        @if (filled($linePoints))
                            <polyline
                                points="{{ $linePoints }}"
                                fill="none"
                                stroke="#9b1c1c"
                                stroke-width="2.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                vector-effect="non-scaling-stroke"
                            />
                        @endif

                        @foreach ($chartSeries as $point)
                            <circle
                                cx="{{ $point['x'] }}"
                                cy="{{ $point['visitorsY'] }}"
                                r="4"
                                fill="#ffffff"
                                stroke="#9b1c1c"
                                stroke-width="2.5"
                                vector-effect="non-scaling-stroke"
                            />
                            <text
                                x="{{ $point['x'] + 15 }}"
                                y="{{ max(22, $point['visitorsY'] - 9) }}"
                                fill="#9b1c1c"
                                stroke="#fff"
                                stroke-width="4"
                                paint-order="stroke"
                                font-size="15"
                                font-weight="800"
                            >{{ $point['visitors'] }}</text>
                            <text
                                x="{{ $point['x'] }}"
                                y="242"
                                text-anchor="middle"
                                fill="#64748b"
                                font-size="15"
                                font-weight="700"
                            >{{ $point['label'] }}</text>
                        @endforeach
                    </svg>
                </div>
            </article>

            <article class="edulaw-traffic-pages">
                <header class="border-b border-slate-200 pb-3">
                    <p class="text-sm font-black text-slate-950">
                        Halaman Teratas
                    </p>
                    @if ($filterLinkVisits > 0)
                        <p class="mt-1 text-xs edulaw-admin-muted">{{ number_format($filterLinkVisits, 0, ',', '.') }} pembukaan tautan filter, umumnya oleh robot, tidak dihitung.</p>
                    @endif
                </header>

                <div class="divide-y divide-slate-200">
                    @forelse ($topPages as $page)
                        <a href="{{ $page['url'] }}" target="_blank" rel="noopener" class="flex items-center justify-between gap-4 py-3 transition hover:bg-slate-50">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-black text-slate-950">
                                    {{ $page['label'] }}
                                </span>
                            </span>
                            <span class="shrink-0 text-right">
                                <span class="edulaw-attention-count is-urgent">
                                    {{ $page['views'] }}
                                </span>
                            </span>
                        </a>
                    @empty
                        <div class="p-6 text-center">
                            <p class="text-sm font-black text-slate-950">
                                Data kunjungan belum tersedia.
                            </p>
                            <p class="mt-1 text-xs edulaw-admin-muted">
                                Kunjungan akan tampil setelah halaman publik dikunjungi.
                            </p>
                        </div>
                    @endforelse
                </div>
            </article>
        </div>
    </section>
</x-filament-widgets::widget>
