<?php

use App\Models\Opportunity;
use App\Support\ExpiredOpportunities;
use Illuminate\Support\Carbon;

function peluang(string $slug, ?string $deadline, string $status = 'open'): Opportunity
{
    return Opportunity::query()->create([
        'title' => $slug, 'slug' => $slug, 'type' => 'career', 'status' => $status, 'deadline' => $deadline,
        'application_link' => 'https://example.test/'.$slug,
    ]);
}

test('hanya peluang yang tenggatnya sudah lewat yang ditutup', function () {
    // 00.30 WIB tanggal 29, masih tanggal 28 menurut UTC.
    Carbon::setTestNow('2026-12-28 17:30:00 UTC');

    $yesterday = peluang('kemarin', '2026-12-28');
    $today = peluang('hari-ini', '2026-12-29');
    $flexible = peluang('fleksibel', null);
    $archived = peluang('arsip', '2026-12-01', 'archived');

    expect(ExpiredOpportunities::close())->toBe(1)
        ->and($yesterday->fresh()->status)->toBe('closed')
        ->and($today->fresh()->status)->toBe('open')
        ->and($flexible->fresh()->status)->toBe('open')
        ->and($archived->fresh()->status)->toBe('archived');
});

test('kunjungan pertama setiap hari menutup peluang yang lewat', function () {
    Carbon::setTestNow('2026-12-29 03:00:00 UTC');
    $first = peluang('pertama', '2026-12-20');
    $next = peluang('berikutnya', '2026-12-29');

    $this->get('/opportunities')->assertOk();
    expect($first->fresh()->status)->toBe('closed')->and($next->fresh()->status)->toBe('open');

    Carbon::setTestNow('2026-12-30 03:00:00 UTC');
    $this->get('/opportunities')->assertOk();
    expect($next->fresh()->status)->toBe('closed');

    $this->get('/opportunities/pertama')->assertOk()->assertSee('Sudah Ditutup');
});
