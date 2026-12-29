<?php

use App\Filament\Resources\Insights\InsightResource\Pages\EditInsight;
use App\Models\Author;
use App\Models\Insight;
use App\Models\User;
use App\Support\ArticleCitation;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

function citedInsight(array $attributes = []): Insight
{
    return Insight::query()->create(['title' => 'Ketika "Budaya" Diatur', 'slug' => 'ketika-budaya-diatur', 'content' => '<p>Isi.</p>', 'status' => 'published', 'published_at' => '2026-09-04 08:00:00', ...$attributes]);
}

it('formats the citation for one, two and many authors', function () {
    $insight = citedInsight();
    $tail = ' “Ketika ‘Budaya’ Diatur,” Edulaw Project, 4 September 2026, '.route('insights.show', $insight->slug).'.';

    expect(ArticleCitation::make($insight, collect(['Ani'])))->toBe('Ani,'.$tail)
        ->and(ArticleCitation::make($insight, collect(['Ani', 'Budi'])))->toBe('Ani dan Budi,'.$tail)
        ->and(ArticleCitation::make($insight, collect(['Ani', 'Budi', 'Cici'])))->toBe('Ani dkk.,'.$tail)
        ->and(ArticleCitation::make($insight, collect()))->toBe(trim($tail));
});

it('shows all authors below the title in order, with the citation', function () {
    $insight = citedInsight();
    foreach (['Budi Kedua' => 2, 'Ani Pertama' => 1] as $name => $order) {
        $insight->authors()->attach(Author::query()->create(['name' => $name, 'slug' => Str::slug($name), 'is_active' => true]), ['author_order' => $order, 'role' => 'Author']);
    }

    $this->get(route('insights.show', $insight->slug))->assertOk()
        ->assertSeeInOrder(['4 September 2026', '</h1>', 'Ditulis oleh', 'Ani Pertama', 'Budi Kedua', 'Cara Mengutip', 'Ani Pertama dan Budi Kedua, “Ketika'], false)
        ->assertDontSee('Pengungkapan Kepentingan');
});

it('publishes a disclosure entered by the editors', function () {
    $user = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password', 'is_active' => true]);
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $insight = citedInsight();

    $this->actingAs($user);
    Livewire::test(EditInsight::class, ['record' => $insight->getKey()])->assertFormFieldExists('disclosure');
    $insight->update(['disclosure' => 'Penulis bekerja di <b>lembaga</b> terkait.']);

    $this->get(route('insights.show', $insight->slug))->assertOk()
        ->assertSeeInOrder(['Pengungkapan Kepentingan', 'Penulis bekerja di &lt;b&gt;lembaga&lt;/b&gt; terkait.', 'Cara Mengutip'], false);
});
