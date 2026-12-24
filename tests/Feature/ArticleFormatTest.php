<?php

use App\Enums\ArticleFormat;
use App\Filament\Resources\Insights\InsightResource;
use App\Filament\Resources\Insights\InsightResource\Pages\EditInsight;
use App\Models\Insight;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

function formattedInsight(array $attributes = []): Insight
{
    return Insight::query()->create([
        'title' => 'Tulisan Format', 'slug' => 'tulisan-format', 'content' => '<p>Isi utama artikel.</p>',
        'status' => 'published', 'published_at' => now()->subDay(), 'reading_time' => 9, ...$attributes,
    ]);
}

it('counts body words without footnote markers and suggests a format', function () {
    $marker = '<sup data-footnote-id="a" data-footnote-content="Sumber panjang sekali">12</sup>';

    expect(ArticleFormat::wordCount("<p>Satu dua{$marker}</p><p>undang-undang empat</p>"))->toBe(4)
        ->and(ArticleFormat::suggestFor(0))->toBeNull()
        ->and(ArticleFormat::suggestFor(600))->toBe(ArticleFormat::Brief)
        ->and(ArticleFormat::suggestFor(1700))->toBe(ArticleFormat::Analysis)
        ->and(InsightResource::articleFormatSuggestion(str_repeat('kata ', 1700)))->toBe('Analisis (1.700 kata tanpa catatan kaki)');
});

it('shows the format and key points before an analysis article', function () {
    $insight = formattedInsight(['article_format' => 'analisis', 'key_points' => ['Butir <b>satu</b>', 'Butir dua', 'Butir tiga']]);

    $this->get(route('insights.show', $insight->slug))
        ->assertOk()
        ->assertSee('Analisis · 9 menit baca')
        ->assertSeeInOrder(['Pokok Gagasan', 'Butir &lt;b&gt;satu&lt;/b&gt;', 'Butir tiga', 'Isi utama artikel.'], false);
    $this->get(route('home'))->assertSee('Analisis · 9 menit baca');
    $this->get(route('insights.index'))->assertSee('Analisis · 9 menit baca');
});

it('leaves brief and unclassified articles without a key point box', function (?string $format) {
    $insight = formattedInsight(['article_format' => $format, 'key_points' => ['Satu', 'Dua', 'Tiga']]);

    $this->get(route('insights.show', $insight->slug))->assertOk()->assertDontSee('data-key-points', false)->assertSee('Isi utama artikel.');
})->with([null, 'ringkas']);

it('lets an admin choose the format and validates the number of key points', function () {
    $user = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password', 'is_active' => true]);
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $this->actingAs($user);
    $insight = formattedInsight(['cover_image' => null, 'status' => 'draft']);

    Livewire::test(EditInsight::class, ['record' => $insight->getKey()])
        ->fillForm(['article_format' => 'analisis'])
        ->fillForm(['key_points' => [['point' => 'Satu'], ['point' => 'Dua']]])
        ->call('save')
        ->assertHasFormErrors(['key_points']);

    Livewire::test(EditInsight::class, ['record' => $insight->getKey()])
        ->fillForm(['article_format' => 'analisis'])
        ->fillForm(['key_points' => [['point' => 'Satu'], ['point' => 'Dua'], ['point' => 'Tiga']]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($insight->fresh()->article_format)->toBe(ArticleFormat::Analysis)
        ->and($insight->fresh()->key_points)->toBe(['Satu', 'Dua', 'Tiga']);
});
