<?php

use App\Models\Program;

it('places program labels below the uncropped poster and above the title', function (string $route, int $days, string $status) {
    Program::query()->create([
        'name' => 'Kelas Poster',
        'slug' => 'kelas-poster',
        'image' => 'programs/poster.webp',
        'event_date' => now()->addDays($days),
        'publication_status' => 'published',
    ]);

    $document = new DOMDocument;
    $document->loadHTML($this->get(route($route))->assertOk()->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    $labels = $xpath->query('//article//*[@data-program-labels]')->item(0);

    expect($labels)->not->toBeNull()
        ->and($labels->textContent)->toContain($status)
        ->and($xpath->query('following-sibling::h3[contains(., "Kelas Poster")]', $labels)->length)->toBe(1)
        ->and($xpath->query('ancestor::article//*[contains(@class, "j-photo-contain")]//img', $labels)->length)->toBe(1)
        ->and($xpath->query('ancestor::article//img[contains(@class, "object-cover")]', $labels)->length)->toBe(0);
})->with([
    'kanal program' => ['programs.index', 10, 'Akan Datang'],
]);
