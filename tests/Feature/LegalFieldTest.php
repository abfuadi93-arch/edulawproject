<?php

use App\Filament\Resources\LegalFields\Pages\ListLegalFields;
use App\Models\Insight;
use App\Models\LegalField;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

function legalInsight(string $slug, string $status = 'published'): Insight
{
    return Insight::query()->create(['title' => str($slug)->headline(), 'slug' => $slug, 'status' => $status, 'published_at' => now()->subDay()]);
}

it('keeps the old categories on the homepage until a field is activated', function () {
    legalInsight('pemilu-serentak')->legalFields()->attach(LegalField::query()->where('slug', 'pemilu')->value('id'));

    $this->get(route('home'))->assertViewHas('homeTopics', fn ($topics): bool => $topics->pluck('name')->contains('Edulaw Insight'));
    $this->get(route('insights.index', ['bidang' => 'pemilu']))->assertNotFound();
});

it('lists only active fields that have published articles and filters the archive', function () {
    LegalField::query()->update(['is_active' => true]);
    $ids = LegalField::query()->pluck('id', 'slug');
    legalInsight('ai-dalam-pemilu')->legalFields()->attach([$ids['pemilu'], $ids['data-teknologi']]);
    legalInsight('draf-pidana', 'draft')->legalFields()->attach($ids['pidana']);
    legalInsight('tanpa-bidang');

    $this->get(route('home'))->assertViewHas('homeTopics', fn ($topics): bool => $topics->pluck('count', 'name')->all() === ['Pemilu' => 1, 'Teknologi dan Data' => 1]);
    $this->get(route('insights.index', ['bidang' => 'pemilu']))
        ->assertOk()
        ->assertSee('Bidang: Pemilu')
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
