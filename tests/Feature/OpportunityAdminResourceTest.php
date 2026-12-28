<?php

use App\Filament\Resources\Opportunities\OpportunityResource;
use App\Filament\Resources\Opportunities\Pages\CreateOpportunity;
use App\Filament\Resources\Opportunities\Pages\EditOpportunity;
use App\Models\Opportunity;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

test('opportunity admin resource derives excerpt seo and og image from content', function () {
    $description = '<p>Peluang ini membuka ruang pengembangan kapasitas hukum, riset kebijakan, dan kolaborasi publik untuk mahasiswa serta komunitas.</p>';

    $data = OpportunityResource::prepareFormDataForPersistence([
        'title' => 'Open Collaboration Edulaw',
        'slug' => '',
        'description' => $description,
        'posters' => [
            'opportunities/open-collaboration.jpg',
            'opportunities/open-collaboration-detail.jpg',
        ],
        'status' => null,
        'seo_title' => null,
        'seo_description' => null,
        'og_image' => null,
    ]);

    expect($data['slug'])->toBe('open-collaboration-edulaw')
        ->and($data['status'])->toBe('open')
        ->and($data['excerpt'])->toStartWith('Peluang ini membuka')
        ->and(mb_strlen($data['excerpt']))->toBeLessThanOrEqual(220)
        ->and($data['seo_title'])->toBe('Open Collaboration Edulaw')
        ->and($data['seo_description'])->toStartWith('Peluang ini membuka')
        ->and(mb_strlen($data['seo_description']))->toBeLessThanOrEqual(180)
        ->and($data['posters'])->toBe([
            'opportunities/open-collaboration.jpg',
            'opportunities/open-collaboration-detail.jpg',
        ])
        ->and($data['poster'])->toBe('opportunities/open-collaboration.jpg')
        ->and($data['og_image'])->toBe('opportunities/open-collaboration.jpg');
});

test('opportunity admin resource preserves a legacy single poster', function () {
    $data = OpportunityResource::prepareFormDataForPersistence([
        'title' => 'Peluang Lama',
        'poster' => 'opportunities/legacy-poster.jpg',
    ]);

    expect($data['posters'])->toBe(['opportunities/legacy-poster.jpg'])
        ->and($data['poster'])->toBe('opportunities/legacy-poster.jpg')
        ->and($data['og_image'])->toBe('opportunities/legacy-poster.jpg');
});

test('opportunity admin resource preserves a concise curated summary', function () {
    $data = OpportunityResource::prepareFormDataForPersistence([
        'title' => 'Peluang dengan Ringkasan Kurasi',
        'excerpt' => 'Kesempatan bagi mahasiswa hukum untuk mengikuti kompetisi tingkat nasional.',
        'description' => '<p>Deskripsi promosi lama yang panjang tidak boleh menggantikan ringkasan kurasi.</p>',
    ]);

    expect($data['excerpt'])->toBe('Kesempatan bagi mahasiswa hukum untuk mengikuti kompetisi tingkat nasional.')
        ->and($data['seo_description'])->toBe('Kesempatan bagi mahasiswa hukum untuk mengikuti kompetisi tingkat nasional.');
});

test('opportunity admin resource normalizes an optional additional link', function () {
    $data = OpportunityResource::prepareFormDataForPersistence([
        'title' => 'Peluang dengan Guidebook',
        'additional_link_label' => '  Unduh Guidebook  ',
        'additional_link_url' => '  https://example.test/guidebook.pdf  ',
    ]);

    expect($data['additional_link_label'])->toBe('Unduh Guidebook')
        ->and($data['additional_link_url'])->toBe('https://example.test/guidebook.pdf');

    $emptyData = OpportunityResource::prepareFormDataForPersistence([
        'title' => 'Peluang Tanpa Tautan Tambahan',
        'additional_link_label' => '',
        'additional_link_url' => '',
    ]);

    expect($emptyData['additional_link_label'])->toBeNull()
        ->and($emptyData['additional_link_url'])->toBeNull();
});

test('opportunity admin resource keeps the primary upload as slide one and appends extra posters', function () {
    $data = OpportunityResource::prepareFormDataForPersistence([
        'title' => 'Peluang dengan Poster Tambahan',
        'poster' => 'opportunities/poster-satu.jpg',
        'additional_posters' => [
            ['image' => 'opportunities/poster-dua.jpg'],
            ['image' => 'opportunities/poster-tiga.jpg'],
        ],
        'og_image' => null,
    ]);

    expect($data['posters'])->toBe([
        'opportunities/poster-satu.jpg',
        'opportunities/poster-dua.jpg',
        'opportunities/poster-tiga.jpg',
    ])
        ->and($data['poster'])->toBe('opportunities/poster-satu.jpg')
        ->and($data['og_image'])->toBe('opportunities/poster-satu.jpg')
        ->and($data)->not->toHaveKey('additional_posters');
});

test('opportunity create form presents a simplified primary flow', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $role = Role::findOrCreate('super_admin');
    $user = User::query()->create([
        'name' => 'Super Admin Poster Peluang',
        'email' => 'opportunity-poster-admin@example.test',
        'password' => 'secret-password',
        'is_active' => true,
    ]);
    $user->assignRole($role);

    $this->actingAs($user)
        ->get(OpportunityResource::getUrl('create'))
        ->assertOk()
        ->assertSeeInOrder(['Informasi Utama', 'Detail Kesempatan', 'Tautan &amp; Sumber', 'Pengaturan Lanjutan', 'Publikasi', 'Deadline', 'Poster'], false)
        ->assertSee('Poster Utama')
        ->assertSee('Poster Lain (Opsional)')
        ->assertDontSee('Tautan Tambahan (Opsional)')
        ->assertDontSee('Informasi Lengkap')
        ->assertSee('Teks Tautan')
        ->assertSee('URL Tautan (Opsional)')
        ->assertSee('Teks Tautan 2 (Opsional)')
        ->assertSee('URL Tautan 2 (Opsional)')
        ->assertSee('Create Opportunity')
        ->assertSee('Simpan Opportunity')
        ->assertSee('Simpan &amp; Buat Lagi', false)
        ->assertSee('Unggah Poster Utama untuk mengaktifkan pilihan ini.');
});

test('opportunity admin resource exposes only open closed and archived statuses', function () {
    expect(OpportunityResource::statusOptions())->toBe([
        'open' => 'Dibuka',
        'closed' => 'Ditutup',
        'archived' => 'Diarsipkan',
    ])
        ->and(OpportunityResource::statusLabel('open'))->toBe('Dibuka')
        ->and(OpportunityResource::statusLabel('closed'))->toBe('Ditutup')
        ->and(OpportunityResource::statusLabel('archived'))->toBe('Diarsipkan')
        ->and(OpportunityResource::statusLabel('draft'))->toBe('Diarsipkan')
        ->and(OpportunityResource::normalizeStatusForForm('draft'))->toBe('open');
});

test('opportunity admin resource exposes career as an opportunity type', function () {
    expect(OpportunityResource::typeOptions())
        ->toHaveKey('career', 'Karier');
});

test('opportunity deadline labels are localized and null safe', function () {
    expect(OpportunityResource::deadlineRelativeLabel(null))->toBeNull()
        ->and(OpportunityResource::deadlineRelativeLabel(today()))->toBe('Berakhir hari ini')
        ->and(OpportunityResource::deadlineRelativeLabel(today()->addDays(3)))->toBe('3 hari lagi')
        ->and(OpportunityResource::deadlineRelativeLabel(today()->subDays(2)))->toBe('Lewat 2 hari');
});

test('saving an opportunity and creating another resets the form', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $user = User::query()->create([
        'name' => 'Opportunity Editor',
        'email' => 'opportunity-editor@example.test',
        'password' => 'secret-password',
        'is_active' => true,
    ]);
    $user->assignRole(Role::findOrCreate('super_admin'));
    $this->actingAs($user);

    Livewire::test(CreateOpportunity::class)
        ->fillForm([
            'title' => 'Kesempatan Riset Baru',
            'slug' => 'kesempatan-riset-baru',
            'type' => 'open_collaboration',
            'status' => 'open',
            'format' => 'Hybrid',
            'application_link' => 'https://example.com/riset',
            'additional_link_label' => 'Kirim Lamaran',
            'additional_link_url' => 'javascript:alert(1)',
            'second_link_label' => 'Daftar',
            'second_link_url' => 'mailto:bukan-email',
        ])
        ->call('createAnother')
        ->assertHasFormErrors(['additional_link_url', 'second_link_url'])
        ->fillForm([
            'additional_link_url' => 'mailto:contact@juristresia.com',
            'second_link_url' => 'mailto:contact@juristresia.com?subject=Lamaran',
        ])
        ->call('createAnother')
        ->assertHasNoFormErrors()
        ->assertNoRedirect()
        ->assertFormSet(['title' => null]);

    $this->assertDatabaseHas('opportunities', [
        'slug' => 'kesempatan-riset-baru',
        'format' => 'Hybrid',
        'second_link_label' => 'Daftar',
        'additional_link_url' => 'mailto:contact@juristresia.com',
        'second_link_url' => 'mailto:contact@juristresia.com?subject=Lamaran',
    ]);
});

test('opportunity summary is kept in full and only shortened on cards', function () {
    $text = trim(str_repeat('BCA membuka program bagi lulusan hukum. ', 12));
    $data = OpportunityResource::prepareFormDataForPersistence(['title' => 'Legal Officer', 'excerpt' => $text, 'status' => 'open', 'type' => 'career']);
    $opportunity = Opportunity::query()->create([...$data, 'application_link' => 'https://example.test/info']);

    expect($opportunity->excerpt)->toBe($text)
        ->and(mb_strlen($opportunity->card_summary))->toBeLessThanOrEqual(220)
        ->and($opportunity->card_summary)->toEndWith('...');

    $this->get(route('opportunities.show', $opportunity->slug))->assertOk()->assertSee($text);
    $this->get(route('opportunities.index'))->assertOk()->assertSee($opportunity->card_summary)->assertDontSee($text);
});

test('ampersands in page metadata are escaped once and markup is removed', function () {
    $opportunity = Opportunity::query()->create([
        'title' => 'Senior Associate – Leks&Co', 'slug' => 'leks-co', 'type' => 'career', 'status' => 'open',
        'excerpt' => 'Ringkasan.', 'seo_description' => 'Lowongan di Leks&Co <script>alert(1)</script>"> bagi advokat.',
        'application_link' => 'https://example.test/info',
    ]);

    $this->get(route('opportunities.show', $opportunity->slug))->assertOk()
        ->assertSee('<title>Senior Associate – Leks&amp;Co | Edulaw Project</title>', false)
        ->assertSee('content="Lowongan di Leks&amp;Co', false)
        ->assertDontSee('&amp;amp;', false)
        ->assertDontSee('<script>alert(1)', false);
});

test('deadlines that vary by programme hide the closing date but still close the opportunity', function () {
    $this->travelTo('2026-12-28 09:00:00');
    $opportunity = Opportunity::query()->create([
        'title' => 'Beasiswa Oxford', 'slug' => 'beasiswa-oxford', 'type' => 'scholarship', 'status' => 'open',
        'excerpt' => 'Ringkasan.', 'deadline' => '2027-01-27', 'deadline_varies' => true, 'featured' => true,
        'application_link' => 'https://example.test/oxford',
    ]);

    foreach ([route('opportunities.show', $opportunity->slug), route('opportunities.index'), route('home'), '/search?q=Oxford'] as $url) {
        $this->get($url)->assertOk()->assertSee('Beasiswa Oxford')
            ->assertSeeText('esuai program studi')->assertDontSeeText('27 Januari');
    }

    $this->travelTo('2027-01-28 09:00:00');
    expect($opportunity->fresh()->is_open_for_applications)->toBeFalse()
        ->and($opportunity->fresh()->deadline_relative_label)->toBe('Deadline berakhir')
        ->and(Opportunity::query()->active()->count())->toBe(0);
});

test('admins can mark a deadline as varying by programme', function () {
    $opportunity = Opportunity::query()->create([
        'title' => 'Beasiswa Oxford', 'slug' => 'beasiswa-oxford', 'type' => 'scholarship', 'status' => 'open',
        'deadline' => '2027-01-27', 'application_link' => 'https://example.test/oxford',
    ]);
    expect($opportunity->fresh()->deadline_varies)->toBeFalse();

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $user = User::query()->create([
        'name' => 'Opportunity Editor',
        'email' => 'opportunity-editor@example.test',
        'password' => 'secret-password',
        'is_active' => true,
    ]);
    $user->assignRole(Role::findOrCreate('super_admin'));
    $this->actingAs($user);
    Livewire::test(EditOpportunity::class, ['record' => $opportunity->getRouteKey()])
        ->fillForm(['deadline_varies' => true])->call('save')->assertHasNoFormErrors();

    expect($opportunity->fresh()->deadline_varies)->toBeTrue()
        ->and($opportunity->fresh()->deadline->toDateString())->toBe('2027-01-27');
});
