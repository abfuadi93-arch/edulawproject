<?php

use App\Filament\Resources\SiteMetrics\Pages\EditSiteMetric;
use App\Filament\Resources\SiteMetrics\SiteMetricResource;
use App\Models\Insight;
use App\Models\Program;
use App\Models\SiteMetric;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

function siteMetricAdmin(string $role = 'super_admin'): User
{
    $user = User::query()->create(['name' => 'Admin '.$role, 'email' => $role.'-'.uniqid().'@example.test', 'password' => 'password', 'is_active' => true]);
    $user->assignRole(Role::findOrCreate($role, 'web'));

    return $user;
}

it('hides the participant figure everywhere until it is activated', function () {
    $this->get(route('home'))->assertOk()->assertDontSee('data-home-impact-stat="Peserta"', false);
    $this->get(route('about'))->assertOk()->assertDontSee('3.800+');

    SiteMetric::query()->where('key', SiteMetric::PARTICIPANTS)->first()->update(['is_active' => true]);

    $this->get(route('home'))
        ->assertSee('data-home-impact-stat="Peserta"', false)
        ->assertSee('3.800+');
    $this->get(route('about'))->assertSee('3.800+');
});

it('hides an activated participant figure without a value', function () {
    SiteMetric::query()->where('key', SiteMetric::PARTICIPANTS)->first()->update(['value' => null, 'is_active' => true]);

    $this->get(route('home'))->assertOk()->assertDontSee('data-home-impact-stat="Peserta"', false);
});

it('uses the same program count on the homepage and the about page', function () {
    foreach (range(1, 7) as $n) {
        Program::query()->create(['name' => "Program {$n}", 'slug' => "program-{$n}", 'event_date' => now()->subDays($n), 'publication_status' => $n === 7 ? 'draft' : 'published']);
    }

    expect(Program::publicCount())->toBe(6);
    $this->get(route('home'))->assertViewHas('credibilityStats', fn ($stats): bool => $stats->firstWhere('label', 'Program Edulaw')['value'] === 6);
    $this->get(route('about'))->assertViewHas('programCount', 6)->assertDontSee('21+');
});

it('requires evidence before the participant figure can be shown', function () {
    $this->actingAs(siteMetricAdmin());
    $metric = SiteMetric::query()->where('key', SiteMetric::PARTICIPANTS)->first();

    Livewire::test(EditSiteMetric::class, ['record' => $metric->getKey()])
        ->fillForm(['value' => '3.800+', 'evidence_note' => null, 'is_active' => true])
        ->call('save')
        ->assertHasFormErrors(['evidence_note']);

    Livewire::test(EditSiteMetric::class, ['record' => $metric->getKey()])
        ->fillForm(['value' => '3.800+', 'evidence_note' => 'Rekap daftar hadir', 'is_active' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(SiteMetric::publicValue(SiteMetric::PARTICIPANTS))->toBe('3.800+')
        ->and($metric->fresh()->updated_by)->not->toBeNull();
});

it('limits the statistics admin to super admins', function () {
    expect(siteMetricAdmin('editor')->can('viewAny', SiteMetric::class))->toBeFalse()
        ->and(SiteMetricResource::canCreate())->toBeFalse();

    $this->actingAs(siteMetricAdmin())->get(SiteMetricResource::getUrl('index'))->assertOk();
});

it('shows only countable figures on the about page', function () {
    foreach (['published' => 3, 'draft' => 2] as $status => $total) {
        foreach (range(1, $total) as $n) {
            Insight::query()->create(['title' => "Tulisan {$status} {$n}", 'slug' => "tulisan-{$status}-{$n}", 'content' => '<p>Isi.</p>', 'status' => $status, 'published_at' => now()->subDay()]);
        }
    }

    $this->get(route('about'))->assertOk()
        ->assertViewHas('insightCount', 3)
        ->assertSee('Tulisan Terbit')->assertSee('Konten Multimedia')
        ->assertDontSee('Kolaborator')->assertDontSee('Jejaring');
});
