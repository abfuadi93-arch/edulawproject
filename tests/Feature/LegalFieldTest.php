<?php

use App\Filament\Resources\LegalFields\Pages\ListLegalFields;
use App\Models\Author;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\LegalField;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

function legalInsight(string $slug, string $status = 'published'): Insight
{
    return Insight::query()->create(['title' => str($slug)->headline(), 'slug' => $slug, 'status' => $status, 'published_at' => now()->subDay()]);
}

it('hides unactivated fields without showing legacy categories', function () {
    legalInsight('pemilu-serentak')->legalFields()->attach(LegalField::query()->where('slug', 'pemilu')->value('id'));

    $this->get(route('home'))->assertViewHas('homeFields', fn ($fields): bool => $fields->isEmpty());
    $this->get(route('insights.index', ['bidang' => 'pemilu']))->assertNotFound();
});

it('lists only active fields that have published articles and filters the archive', function () {
    LegalField::query()->update(['is_active' => true]);
    $ids = LegalField::query()->pluck('id', 'slug');
    legalInsight('ai-dalam-pemilu')->legalFields()->attach([$ids['pemilu'], $ids['data-teknologi']]);
    legalInsight('draf-pidana', 'draft')->legalFields()->attach($ids['pidana']);
    legalInsight('tanpa-bidang');

    foreach (range(1, 6) as $i) {
        legalInsight('pembuka-'.$i)->update(['published_at' => now()->subHours($i)]);
    }

    $this->get(route('home'))->assertViewHas('homeFields', fn ($fields): bool => $fields->pluck('name')->all() === ['Pemilu', 'Teknologi dan Data']);
    $this->get(route('insights.index', ['bidang' => 'pemilu']))
        ->assertOk()
        ->assertSee('1 tulisan · Pemilu')
        ->assertViewHas('insights', fn ($insights): bool => $insights->pluck('slug')->all() === ['ai-dalam-pemilu']);
    $this->get('/insight/kategori/edulaw-insight')->assertOk();
});

it('applies only approved CSV rows and only with the write option', function () {
    $approved = legalInsight('disetujui');
    $pending = legalInsight('belum-disetujui');
    $path = tempnam(sys_get_temp_dir(), 'bidang');
    file_put_contents($path, "\u{FEFF}id,slug,judul,usulan_bidang,disetujui\n1,disetujui,\"A, B\",Pemilu; Teknologi dan Data,ya\n2,belum-disetujui,C,Pidana,\n");

    $this->artisan('edulaw:apply-legal-fields', ['csv' => $path])->assertSuccessful();
    expect($approved->legalFields()->count())->toBe(0);

    $this->artisan('edulaw:apply-legal-fields', ['csv' => $path, '--write' => true])->assertSuccessful();
    expect($approved->legalFields()->pluck('slug')->sort()->values()->all())->toBe(['data-teknologi', 'pemilu'])
        ->and($pending->legalFields()->count())->toBe(0);
});

it('shows the legal field admin list', function () {
    $user = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password', 'is_active' => true]);
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $this->actingAs($user);

    Livewire::test(ListLegalFields::class)->assertOk()->assertSee('Teknologi dan Data');
});

it('shows the legal fields of published articles as the focus of a profile, not legacy categories', function () {
    LegalField::query()->update(['is_active' => true]);
    $fields = LegalField::query()->pluck('id', 'slug');
    $category = InsightCategory::query()->create(['name' => 'Kategori Lama Uji', 'slug' => 'kategori-lama-uji', 'is_active' => true]);
    $author = Author::query()->create(['name' => 'Penulis Bidang', 'slug' => 'penulis-bidang', 'position' => 'Peneliti', 'is_active' => true]);

    foreach ([['a', 'published', 'pemilu'], ['b', 'published', 'pemilu'], ['c', 'published', 'data-teknologi'], ['d', 'draft', 'pidana']] as [$slug, $status, $field]) {
        $insight = legalInsight('fokus-'.$slug, $status);
        $insight->update(['insight_category_id' => $category->id]);
        $insight->legalFields()->attach($fields[$field]);
        $author->insights()->attach($insight->id, ['author_order' => 1, 'role' => 'Penulis']);
    }

    $this->get(route('profiles.show', $author->slug))
        ->assertOk()
        ->assertViewHas('focusTopics', fn ($topics): bool => $topics->all() === ['Pemilu', 'Teknologi dan Data'])
        ->assertSee('<span class="profile-chip">Pemilu</span>', false)
        ->assertDontSee('Kategori Lama Uji');

    $author->update(['interests' => 'Hukum Pemilu']);

    $this->get(route('profiles.show', $author->slug))
        ->assertOk()
        ->assertSee('<span class="profile-chip">Hukum Pemilu</span>', false)
        ->assertDontSee('<span class="profile-chip">Pemilu</span>', false);
});
