<x-filament-widgets::widget>
    <section class="edulaw-admin-card">
        <header class="edulaw-performance-panel-header">
            <div class="flex items-start gap-3">
                <span class="edulaw-performance-panel-icon bg-rose-50 text-rose-700">
                    <x-filament::icon icon="heroicon-o-shield-exclamation" class="h-5 w-5" />
                </span>
                <div>
                    <p class="text-sm font-black text-slate-950">Pemeriksaan Panel Admin</p>
                    <p class="mt-1 text-xs leading-5 edulaw-admin-muted">
                        Konfigurasi dan konten yang perlu perhatian sebelum tampil di situs.
                    </p>
                </div>
            </div>
        </header>

        <div class="grid gap-x-10 lg:grid-cols-3">
            @forelse ($alerts as $alert)
                <article class="border-b border-slate-200 py-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-black text-slate-950">
                                {{ $alert['label'] }}
                            </p>
                            <p class="mt-1 text-xs leading-5 edulaw-admin-muted">
                                {{ $alert['description'] }}
                            </p>
                        </div>
                        <span class="edulaw-alert-level {{ $alert['severity'] === 'critical' ? 'is-urgent' : '' }}">
                            {{ ['critical' => 'Kritis', 'high' => 'Tinggi'][$alert['severity']] ?? 'Ditinjau' }}
                        </span>
                    </div>
                </article>
            @empty
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm font-bold text-emerald-700">
                    Tidak ada peringatan penting saat ini.
                </div>
            @endforelse
        </div>
    </section>
</x-filament-widgets::widget>
