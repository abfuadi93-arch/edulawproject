<?php

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\Insight;
use App\Models\Opportunity;
use App\Models\User;
use App\Support\SafeHtml;
use Database\Seeders\RolePermissionSeeder;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Livewire\Livewire;

test('naskah disaring di server tanpa mengubah penataan yang wajar', function () {
    $safe = '<h3 dir="ltr" style="text-align: justify">Judul</h3><p role="presentation">Teks<sup class="edulaw-footnote-ref" data-footnote-id="a1" data-footnote-number="1" id="fnref-1"><a href="#fn-1" aria-label="Catatan 1">1</a></sup></p><ol start="3" style="list-style-type: lower-alpha"><li aria-level="1">Butir</li></ol><blockquote>Kutipan</blockquote><figure class="image"><img src="/storage/a.jpg" alt="A" width="600"><figcaption>Ket</figcaption></figure><table><tbody><tr><td colspan="2">Sel</td></tr></tbody></table>';
    $clean = SafeHtml::clean($safe);

    foreach (['text-align: justify', 'data-footnote-id="a1"', 'id="fnref-1"', 'href="#fn-1"', 'start="3"', 'lower-alpha', '<blockquote>', '<figcaption>', 'src="/storage/a.jpg"', 'colspan="2"', 'dir="ltr"', 'aria-label="Catatan 1"'] as $kept) {
        expect($clean)->toContain($kept);
    }

    $hostile = SafeHtml::clean('<p onclick="x()" style="position:fixed;text-align:left;background:url(//e.test)">Aman<script>curi()</script><a href="javascript:x()">t</a><img src="a.jpg" onerror="x()"><iframe src="//e.test"></iframe><font color="red">tetap terbaca</font></p><svg onload="x()"></svg>');

    expect($hostile)->toContain('Aman')->toContain('tetap terbaca')->toContain('text-align: left')
        ->not->toContain('onclick')->not->toContain('onerror')->not->toContain('curi')->not->toContain('javascript')
        ->not->toContain('iframe')->not->toContain('svg')->not->toContain('position')->not->toContain('e.test')
        ->and(SafeHtml::clean('Teks biasa & tanpa tag'))->toBe('Teks biasa & tanpa tag')
        ->and(strlen(strip_tags(SafeHtml::clean('<p>'.str_repeat('kata ', 60000).'</p>'))))->toBe(300000);
});

test('skrip yang tersimpan tidak ikut tampil di halaman publik', function () {
    $insight = Insight::query()->create(['title' => 'Uji', 'slug' => 'uji', 'status' => 'published', 'published_at' => now(), 'content' => '<p>Isi naskah.</p><script>curiSesi()</script><img src="x" onerror="curiSesi()">']);
    $opportunity = Opportunity::query()->create(['title' => 'Peluang', 'slug' => 'peluang', 'type' => 'career', 'status' => 'open', 'description' => '<p>Rincian.</p><script>curiSesi()</script>']);

    $this->get(route('insights.show', $insight->slug))->assertOk()->assertSee('Isi naskah.')->assertDontSee('<script>curiSesi', false)->assertDontSee('onerror="curiSesi', false);
    $this->get(route('opportunities.show', $opportunity->slug))->assertOk()->assertSee('Rincian.')->assertDontSee('<script>curiSesi', false);
});

test('halaman membawa kebijakan keamanan konten', function () {
    $response = $this->get('/kontak')->assertOk();

    expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'self'")->toContain("object-src 'none'")
        ->and($response->headers->get('Cross-Origin-Opener-Policy'))->toBe('same-origin');
});

test('password baru harus kuat', function () {
    $this->seed(RolePermissionSeeder::class);
    $admin = User::query()->create(['name' => 'A', 'email' => 'a@example.test', 'password' => 'password', 'is_active' => true]);
    $admin->assignRole('super_admin');
    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $role = $admin->roles()->value('id');

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'B', 'email' => 'b@example.test', 'password' => 'pendek1', 'password_confirmation' => 'pendek1', 'roles' => [$role]])
        ->call('create')->assertHasFormErrors(['password']);
    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'B', 'email' => 'b@example.test', 'password' => 'kata sandi 2026', 'password_confirmation' => 'kata sandi 2026', 'roles' => [$role]])
        ->call('create')->assertHasNoFormErrors();
});

test('verifikasi dua langkah tersimpan terenkripsi, diminta saat masuk, dan dapat direset', function () {
    $user = User::query()->create(['name' => 'A', 'email' => 'a@example.test', 'password' => 'password', 'is_active' => true]);
    $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    expect($user->hasTwoFactor())->toBeTrue()
        ->and($user->getRawOriginal('app_authentication_secret'))->not->toContain('JBSWY3DPEHPK3PXP')
        ->and($user->toArray())->not->toHaveKey('app_authentication_secret');

    Livewire::test(Login::class)
        ->fillForm(['email' => 'a@example.test', 'password' => 'password'])
        ->call('authenticate');
    $this->assertGuest();

    $this->artisan('edulaw:reset-2fa', ['email' => 'a@example.test'])->assertSuccessful();
    expect($user->fresh()->hasTwoFactor())->toBeFalse();

    Livewire::test(Login::class)
        ->fillForm(['email' => 'a@example.test', 'password' => 'password'])
        ->call('authenticate');
    $this->assertAuthenticatedAs($user);
});
