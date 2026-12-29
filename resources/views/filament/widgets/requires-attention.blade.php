<x-filament-widgets::widget>
    <section class="edulaw-admin-card">
        <header class="edulaw-performance-panel-header">
            <div class="flex items-start gap-3">
                <span class="edulaw-performance-panel-icon bg-rose-50 text-rose-700">
                    <x-filament::icon icon="heroicon-o-bell-alert" class="h-5 w-5" />
                </span>
                <div>
                <p class="text-sm font-black text-slate-950">
                    Perlu Perhatian
                </p>
                <p class="mt-1 text-xs leading-5 edulaw-admin-muted">
                    Kiriman dan konten yang menunggu tindakan.
                </p>
                </div>
            </div>
            <span class="edulaw-performance-period">{{ $pendingCount }} hal</span>
        </header>

        <div class="divide-y divide-slate-200">
            @forelse ($items as $item)
                <a href="{{ $item['url'] }}" class="flex items-center justify-between gap-4 py-3 transition hover:bg-slate-50">
                    <span class="flex min-w-0 items-center gap-3">
                        <x-filament::icon :icon="$item['icon']" class="edulaw-attention-icon" />
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-black text-slate-950">
                                {{ $item['label'] }}
                            </span>
                            @if (filled($item['note'] ?? null))
                                <span class="mt-0.5 block text-xs edulaw-admin-muted">{{ $item['note'] }}</span>
                            @endif
                        </span>
                    </span>
                    <span class="edulaw-attention-count {{ $item['tone'] === 'red' ? 'is-urgent' : '' }}">
                        {{ $item['count'] }}
                    </span>
                </a>
            @empty
                <div class="flex items-center gap-3 p-5">
                    <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
                        <x-filament::icon icon="heroicon-o-check" class="h-5 w-5" />
                    </div>
                    <p class="text-sm font-black text-emerald-700">Tidak ada tindakan tertunda.</p>
                </div>
            @endforelse
        </div>
    </section>
</x-filament-widgets::widget>
