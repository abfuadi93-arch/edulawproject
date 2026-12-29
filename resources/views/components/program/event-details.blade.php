@props(['program'])

<section aria-labelledby="event-details-title">
    <x-shared.ruled-heading id="event-details-title">Jadwal &amp; lokasi</x-shared.ruled-heading>

    @if (in_array($program->event_status, ['EventCancelled', 'EventPostponed', 'EventRescheduled'], true))
        <p class="j-note mb-4">
            {{ match ($program->event_status) {
                'EventCancelled' => 'Acara dibatalkan. Jadwal di bawah adalah jadwal yang semula diumumkan.',
                'EventPostponed' => 'Acara ditunda. Jadwal di bawah adalah jadwal semula; tanggal baru belum diumumkan.',
                default => 'Acara dijadwalkan ulang. Jadwal di bawah merupakan jadwal terbaru.',
            } }}
        </p>
    @endif

    <dl class="j-facts j-facts-wide">
        <div>
            <dt>Tanggal Mulai</dt>
            <dd>
                @if ($program->eventDateValue())
                    <time datetime="{{ $program->eventDateValue() }}">{{ $program->eventDateLabel() }}</time>
                @else
                    Jadwal belum diumumkan
                @endif
            </dd>
        </div>
        @if ($program->eventDateValue(true))
            <div><dt>Tanggal Selesai</dt><dd><time datetime="{{ $program->eventDateValue(true) }}">{{ $program->eventDateLabel(true) }}</time></dd></div>
        @endif
        @if ($program->location || $program->online_url || $program->venue_address_label)
            <div>
                <dt>Lokasi</dt>
                <dd>
                    @if ($program->location)<p>{{ $program->location }}</p>@endif
                    @if ($program->format !== 'online' && $program->venue_address_label)<p>{{ $program->venue_address_label }}</p>@endif
                    @if (in_array($program->format, ['online', 'hybrid'], true) && $program->online_url)
                        <a href="{{ $program->online_url }}" target="_blank" rel="noopener">Halaman Acara Daring ↗</a>
                    @endif
                </dd>
            </div>
        @endif
        <div>
            <dt>Penyelenggara</dt>
            <dd>
                @if ($program->organizer_website)
                    <a href="{{ $program->organizer_website }}" target="_blank" rel="noopener">{{ $program->organizer }}&nbsp;↗</a>
                @else
                    {{ $program->organizer }}
                @endif
            </dd>
        </div>
    </dl>
</section>
