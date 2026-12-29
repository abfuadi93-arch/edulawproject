<x-filament-widgets::widget>
    <details class="edulaw-admin-card edulaw-writing-guide" @if ($open) open @endif>
        <summary>
            <x-filament::icon icon="heroicon-o-book-open" class="h-5 w-5" />
            <span>
                <strong>Panduan Penulis</strong>
                <small>Panjang naskah, judul, ringkasan, subjudul, dan rujukan.</small>
            </span>
            <x-filament::icon icon="heroicon-m-chevron-down" class="edulaw-writing-guide-chevron h-5 w-5" />
        </summary>
        @include('filament.partials.writing-guide-items')
        <p class="edulaw-writing-guide-more">
            Prinsip dan standar sumber selengkapnya ada di
            <a href="{{ route('editorial-standards') }}" target="_blank" rel="noopener">Standar Editorial</a>.
        </p>
    </details>
</x-filament-widgets::widget>
