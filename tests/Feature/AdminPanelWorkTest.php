<?php

use App\Filament\Resources\CollaborationSubmissions\CollaborationSubmissionResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\Opportunities\OpportunityResource;
use App\Filament\Resources\Opportunities\Pages\ListOpportunities;
use App\Filament\Widgets\RequiresAttentionWidget;
use App\Models\CollaborationSubmission;
use App\Models\ContactMessage;
use App\Models\Opportunity;
use App\Models\PageVisit;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;

function panelAdmin(): User
{
    test()->seed(RolePermissionSeeder::class);
    $user = User::query()->create(['name' => 'Admin Panel', 'email' => 'panel@example.test', 'password' => 'password', 'is_active' => true]);
    $user->assignRole('super_admin');

    return $user;
}

test('pesan dan kolaborasi baru tampil di menu dan kotak perlu perhatian', function () {
    $this->actingAs(panelAdmin());
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    expect(ContactMessageResource::getNavigationBadge())->toBeNull();

    ContactMessage::query()->create(['name' => 'A', 'email' => 'a@example.test', 'subject' => 'S', 'message' => 'M', 'status' => 'new']);
    ContactMessage::query()->create(['name' => 'B', 'email' => 'b@example.test', 'subject' => 'S', 'message' => 'M', 'status' => 'replied']);
    CollaborationSubmission::query()->create(['name' => 'C', 'email' => 'c@example.test', 'message' => 'M', 'status' => 'new']);

    expect(ContactMessageResource::getNavigationBadge())->toBe('1')
        ->and(CollaborationSubmissionResource::getNavigationBadge())->toBe('1');

    Livewire::test(RequiresAttentionWidget::class)
        ->assertSee('Pesan belum dibaca')
        ->assertSee('Usulan kolaborasi baru')
        ->assertSee(ContactMessageResource::getUrl('index', ['tab' => 'new']), false);
});

test('peringatan peluang membuka daftar yang lewat tenggat', function () {
    $this->actingAs(panelAdmin());
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $expired = Opportunity::query()->create(['title' => 'Peluang Lewat', 'slug' => 'peluang-lewat', 'type' => 'career', 'status' => 'open', 'deadline' => now()->subDays(3)]);
    $running = Opportunity::query()->create(['title' => 'Peluang Berjalan', 'slug' => 'peluang-berjalan', 'type' => 'career', 'status' => 'open', 'deadline' => now()->addDays(9)]);

    Livewire::test(RequiresAttentionWidget::class)
        ->assertSee('Peluang lewat tenggat')
        ->assertSee(OpportunityResource::getUrl('index', ['tab' => 'expired']), false);

    Livewire::test(ListOpportunities::class, ['activeTab' => 'expired'])
        ->assertCanSeeTableRecords([$expired])
        ->assertCanNotSeeTableRecords([$running]);
});

test('kunjungan pengguna panel tidak dicatat', function () {
    $this->actingAs(panelAdmin())->get('/')->assertOk();

    expect(PageVisit::query()->count())->toBe(0);
});

test('tautan filter dipisahkan dari kunjungan pembaca', function () {
    foreach (['?bidang=pemilu' => 'insights.index', '?page=2' => 'insights.index', '' => 'insights.index', '?ref=x' => 'insights.show', '?utm_source=ig' => 'insights.index'] as $query => $route) {
        PageVisit::query()->create(['visitor_id' => 'v', 'method' => 'GET', 'path' => 'insight', 'full_url' => 'https://edulawproject.id/insight'.$query, 'route_name' => $route, 'status_code' => 200, 'visited_at' => now()]);
    }
    PageVisit::query()->create(['visitor_id' => 'v', 'method' => 'GET', 'path' => 'x', 'full_url' => 'https://edulawproject.id/x?a=1', 'route_name' => null, 'status_code' => 200, 'visited_at' => now()]);

    expect(PageVisit::query()->fromFilterLinks()->count())->toBe(1)
        ->and(PageVisit::query()->audience()->count())->toBe(5);
});

test('panel berbahasa Indonesia tanpa mengubah bahasa halaman publik', function () {
    $this->get('/')->assertSee('lang="id"', false);
    $this->actingAs(panelAdmin())->get('/admin')->assertOk()->assertSee('lang="id"', false)->assertSee('Dasbor');
});

test('menu akun menuju halaman keamanan dan avatar tidak memanggil layanan luar', function () {
    $this->actingAs(panelAdmin())->get('/admin')->assertOk()
        ->assertSee('href="'.Filament::getPanel('admin')->getProfileUrl().'"', false)
        ->assertSee('Keamanan Akun')
        ->assertDontSee('ui-avatars.com', false);

    $this->get(Filament::getPanel('admin')->getProfileUrl())->assertOk()->assertSee('Aplikasi authenticator');
});
