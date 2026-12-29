<?php

use App\Models\Author;
use App\Models\ContentBlock;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\Publication;
use App\Models\PublicationType;
use App\Models\User;
use Illuminate\Support\Str;

function givePublishedInsight(Author ...$authors): Insight
{
    $insight = Insight::query()->create([
        'title' => 'Tulisan Terbit Tim', 'slug' => 'tulisan-terbit-tim-'.Str::lower(Str::random(8)),
        'content' => '<p>Isi tulisan.</p>', 'status' => 'published', 'published_at' => now()->subDay(),
    ]);
    $insight->authors()->attach(collect($authors)->pluck('id'));

    return $insight;
}

test('active public profile page shows biography writings and publications', function () {
    $author = Author::query()->create([
        'name' => 'Aulia Rahman',
        'slug' => 'aulia-rahman',
        'bio' => 'Penulis hukum tata negara dan kebijakan publik.',
        'institution' => 'Edulaw Project',
        'position' => 'Researcher',
        'profile_type' => 'internal_author',
        'is_active' => true,
    ]);

    $category = InsightCategory::query()->create([
        'name' => 'Konstitusi',
        'slug' => 'konstitusi',
        'is_active' => true,
    ]);

    $type = PublicationType::query()->create([
        'name' => 'Policy Brief',
        'slug' => 'policy-brief',
        'is_active' => true,
    ]);

    $publishedInsight = Insight::query()->create([
        'insight_category_id' => $category->id,
        'title' => 'Membaca Konstitusi Secara Publik',
        'slug' => 'membaca-konstitusi-secara-publik',
        'excerpt' => 'Tulisan tentang literasi konstitusi.',
        'status' => 'published',
        'published_at' => now(),
        'reading_time' => 5,
    ]);

    $draftInsight = Insight::query()->create([
        'insight_category_id' => $category->id,
        'title' => 'Catatan Draft Tidak Tampil',
        'slug' => 'catatan-draft-tidak-tampil',
        'status' => 'draft',
    ]);

    $publication = Publication::query()->create([
        'publication_type_id' => $type->id,
        'title' => 'Policy Brief Literasi Konstitusi',
        'slug' => 'policy-brief-literasi-konstitusi',
        'excerpt' => 'Publikasi tentang literasi konstitusi.',
        'status' => 'published',
        'published_at' => now()->toDateString(),
    ]);

    $author->insights()->attach($publishedInsight->id, ['author_order' => 1, 'role' => 'Author']);
    $author->insights()->attach($draftInsight->id, ['author_order' => 2, 'role' => 'Author']);
    $author->publications()->attach($publication->id, ['author_order' => 1, 'role' => 'Author']);

    $this->get(route('profiles.show', $author->slug))
        ->assertOk()
        ->assertSee('Aulia Rahman')
        ->assertSee('Penulis hukum tata negara dan kebijakan publik.')
        ->assertSee('Membaca Konstitusi Secara Publik')
        ->assertSee('Policy Brief Literasi Konstitusi')
        ->assertDontSee('Catatan Draft Tidak Tampil');
});

test('inactive public profile page is not visible', function () {
    $author = Author::query()->create([
        'name' => 'Profil Nonaktif',
        'slug' => 'profil-nonaktif',
        'is_active' => false,
    ]);

    $this->get(route('profiles.show', $author->slug))
        ->assertNotFound();
});

test('technical super admin author cannot become a public profile', function () {
    Author::query()->create([
        'name' => 'Super Admin',
        'slug' => 'super-admin',
        'position' => 'admin',
        'is_active' => true,
    ]);

    $this->get('/profil/super-admin')->assertNotFound();
});

test('public profile hides technical user data', function () {
    $user = User::query()->create([
        'name' => 'Nabila Publik',
        'email' => 'login-internal@example.test',
        'password' => bcrypt('password'),
        'position' => 'user',
        'institution' => 'user',
    ]);

    $author = Author::query()->create([
        'user_id' => $user->id,
        'name' => 'Nabila Publik',
        'slug' => 'nabila-publik',
        'is_active' => true,
    ]);

    $this->get(route('profiles.show', $author->slug))
        ->assertOk()
        ->assertSee('Nabila Publik')
        ->assertSee('Contributor')
        ->assertSee('Edulaw Project')
        ->assertDontSee('merupakan bagian dari Edulaw Project yang berkontribusi')
        ->assertSee('<meta name="robots" content="noindex,follow">', false)
        ->assertDontSeeText('user')
        ->assertDontSee('login-internal@example.test');
});

test('public profile shows compact latest writings without pagination', function () {
    $author = Author::query()->create([
        'name' => 'Penulis Ringkas',
        'slug' => 'penulis-ringkas',
        'is_active' => true,
    ]);

    $category = InsightCategory::query()->create([
        'name' => 'Legal Insight',
        'slug' => 'legal-insight',
        'is_active' => true,
    ]);

    foreach (range(1, 5) as $index) {
        $insight = Insight::query()->create([
            'insight_category_id' => $category->id,
            'title' => "Tulisan Ringkas {$index}",
            'slug' => "tulisan-ringkas-{$index}",
            'excerpt' => "Ringkasan tulisan {$index}.",
            'status' => 'published',
            'published_at' => now()->subDays($index),
            'reading_time' => $index + 1,
        ]);

        $author->insights()->attach($insight->id, ['author_order' => $index, 'role' => 'Author']);
    }

    $this->get(route('profiles.show', $author->slug))
        ->assertOk()
        ->assertSee('Tulisan terbaru')
        ->assertSee('Lihat semua tulisan')
        ->assertSee('Tulisan Ringkas 1')
        ->assertSee('Tulisan Ringkas 4')
        ->assertDontSee('Tulisan Ringkas 5')
        ->assertSee('author=penulis-ringkas', false)
        ->assertDontSee('Pagination Navigation');
});

test('public profile limits publications to latest three compact items', function () {
    $author = Author::query()->create([
        'name' => 'Peneliti Publikasi',
        'slug' => 'peneliti-publikasi',
        'is_active' => true,
    ]);

    $type = PublicationType::query()->create([
        'name' => 'Kajian',
        'slug' => 'kajian',
        'is_active' => true,
    ]);

    foreach (range(1, 4) as $index) {
        $publication = Publication::query()->create([
            'publication_type_id' => $type->id,
            'title' => "Publikasi Ringkas {$index}",
            'slug' => "publikasi-ringkas-{$index}",
            'excerpt' => "Ringkasan publikasi {$index}.",
            'status' => 'published',
            'published_at' => now()->subDays($index)->toDateString(),
        ]);

        $author->publications()->attach($publication->id, ['author_order' => $index, 'role' => 'Author']);
    }

    $this->get(route('profiles.show', $author->slug))
        ->assertOk()
        ->assertSee('id="publikasi"', false)
        ->assertSee('4 publikasi')
        ->assertSee('Publikasi Ringkas 1')
        ->assertSee('Publikasi Ringkas 3')
        ->assertDontSee('Publikasi Ringkas 4')
        ->assertDontSee('Pagination Navigation');
});

test('about page team cards link to active public profiles', function () {
    $activeProfile = Author::query()->create([
        'name' => 'Abdul Basid Fuadi',
        'slug' => 'abdul-basid-fuadi',
        'photo' => 'authors/abdul-basid-fuadi.webp',
        'position' => 'Founder',
        'interests' => 'Hukum tata negara, demokrasi',
        'profile_type' => 'founder',
        'sort_order' => 10,
        'is_active' => true,
    ]);

    $inactiveProfile = Author::query()->create([
        'name' => 'Azmi Fathu Rohman',
        'slug' => 'azmi-fathu-rohman',
        'profile_type' => 'co_founder',
        'is_active' => false,
    ]);

    $directorProfile = Author::query()->create([
        'name' => 'Umi Zakia Azzahro',
        'slug' => 'umi-zakia-azzahro',
        'position' => 'Director of Operations (non-aktif)',
        'interests' => 'Operasional, kolaborasi',
        'profile_type' => 'co_founder',
        'sort_order' => 12,
        'is_active' => true,
    ]);

    $managerProfile = Author::query()->create([
        'name' => 'Manager Baru',
        'slug' => 'manager-baru',
        'position' => 'Manager Editorial',
        'interests' => 'Editorial, riset hukum',
        'profile_type' => 'manager',
        'sort_order' => 20,
        'is_active' => true,
    ]);

    $firstManagerProfile = Author::query()->create([
        'name' => 'Zed Manager',
        'slug' => 'zed-manager',
        'position' => 'Manager Program',
        'interests' => 'Program',
        'profile_type' => 'manager',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $teamProfile = Author::query()->create([
        'name' => 'Fadlah Nur',
        'slug' => 'fadlah-nur',
        'position' => 'Junior Researcher',
        'profile_type' => 'team',
        'organization_group' => 'research_team',
        'sort_order' => 30,
        'is_active' => true,
    ]);

    $seniorResearcherProfile = Author::query()->create([
        'name' => 'Lalu Rizqi Ramdani Alfaen',
        'slug' => 'lalu-rizqi-ramdani-alfaen',
        'position' => 'Senior Researcher',
        'profile_type' => 'team',
        'organization_group' => 'research_team',
        'sort_order' => 99,
        'is_active' => true,
    ]);

    foreach (['Opportunity Administrator', 'Designer Grafis'] as $index => $position) {
        Author::query()->create([
            'name' => 'Tim '.$position,
            'slug' => 'tim-support-'.$index,
            'position' => $position,
            'profile_type' => 'team',
            'organization_group' => 'creative_operations',
            'sort_order' => $index,
            'is_active' => true,
        ]);
    }

    $internshipProfile = Author::query()->create([
        'name' => 'Intern Baru',
        'slug' => 'intern-baru',
        'position' => 'Internship Member',
        'profile_type' => 'team',
        'organization_group' => 'internship_member',
        'sort_order' => 100,
        'is_active' => true,
    ]);

    $writerProfile = Author::query()->create([
        'name' => 'Penulis Baru',
        'slug' => 'penulis-baru',
        'position' => 'Writer',
        'profile_type' => 'team',
        'organization_group' => 'writer',
        'sort_order' => 101,
        'is_active' => true,
    ]);

    $speakerProfile = Author::query()->create([
        'name' => 'Pembicara Baru',
        'slug' => 'pembicara-baru',
        'position' => 'Speaker and Moderator',
        'profile_type' => 'team',
        'organization_group' => 'speaker_moderator',
        'sort_order' => 102,
        'is_active' => true,
    ]);

    $lastStructureProfile = null;
    foreach (range(1, 12) as $index) {
        $lastStructureProfile = Author::query()->create([
            'name' => sprintf('Struktur Contributor %02d', $index),
            'slug' => sprintf('struktur-contributor-%02d', $index),
            'position' => 'Contributor',
            'profile_type' => 'team',
            'sort_order' => 200 + $index,
            'is_active' => true,
        ]);
    }

    givePublishedInsight(...Author::query()->where('profile_type', 'team')->get());

    $publicOnlyProfile = Author::query()->create([
        'name' => 'Kontributor Publik',
        'slug' => 'kontributor-publik',
        'bio' => 'Profil publik yang tidak masuk struktur organisasi.',
        'profile_type' => 'team',
        'is_active' => true,
        'show_in_organization' => false,
    ]);

    Author::query()->create([
        'name' => 'Super Admin',
        'slug' => 'super-admin',
        'position' => 'superadmin',
        'profile_type' => 'team',
        'is_active' => true,
    ]);

    Author::query()->create([
        'name' => 'Redaksi Edulaw',
        'slug' => 'redaksi-edulaw',
        'position' => 'admin',
        'profile_type' => 'team',
        'is_active' => true,
    ]);

    ContentBlock::query()->create([
        'area' => 'about.managers',
        'title' => 'Nabila Rahma',
        'subtitle' => 'Manager Program',
        'body' => 'Mengelola perencanaan, pelaksanaan, dan evaluasi program edukasi hukum.',
        'is_active' => true,
    ]);

    $this->get(route('about'))
        ->assertOk()
        ->assertSee('Penggerak Edulaw Project')
        ->assertSee('Menjadi wadah pengetahuan hukum yang menjunjung kesetaraan, kemanusiaan, dan kemajuan, agar setiap warga dapat memahami dan memperjuangkan haknya.')
        ->assertSee('Menyediakan pendidikan hukum yang kontekstual, inklusif, dan mudah diakses.')
        ->assertSee('Memperluas akses publik terhadap pengetahuan hukum yang mendukung keadilan dan demokrasi.')
        ->assertSeeInOrder([
            'Mengapa Edulaw Hadir?',
            'Founder & Co-Founder',
            'Abdul Basid Fuadi',
            'Founder',
            'Azmi Fathu Rohman',
            'Co-Founder',
            'Faraz Almira Arelia',
            'Co-Founder',
            'Umi Zakia Azzahro',
            'Co-Founder',
            'Visi',
            'Misi',
            'Edukasi, Riset, Publikasi, dan Kolaborasi',
            '1 Hari 1 Tulisan',
            '23 Juni 2023',
            'Penggerak Edulaw Project',
        ])
        ->assertSee(route('profiles.show', $activeProfile->slug), false)
        ->assertSee(route('profiles.show', $directorProfile->slug), false)
        ->assertSee(route('profiles.show', $managerProfile->slug), false)
        ->assertSee(route('profiles.show', $firstManagerProfile->slug), false)
        ->assertSee(route('profiles.show', $teamProfile->slug), false)
        ->assertSee(route('profiles.show', $seniorResearcherProfile->slug), false)
        ->assertSee(route('profiles.show', $internshipProfile->slug), false)
        ->assertSee(route('profiles.show', $writerProfile->slug), false)
        ->assertSee(route('profiles.show', $speakerProfile->slug), false)
        ->assertSee(route('profiles.show', $lastStructureProfile->slug), false)
        ->assertSeeInOrder(['Director', 'Umi Zakia Azzahro', 'Director of Operations', 'Manager'])
        ->assertSeeInOrder(['Zed Manager', 'Manager Baru'])
        ->assertSeeInOrder([
            'Research Team',
            'Lalu Rizqi Ramdani Alfaen',
            'Senior Researcher',
            'Fadlah Nur',
            'Junior Researcher',
            'Creative & Operations',
            'Tim Opportunity Administrator',
            'Tim Designer Grafis',
            'Writer',
            'Penulis Baru',
            'Writer',
            'Speaker & Moderator',
            'Pembicara Baru',
            'Speaker and Moderator',
            'Contributor',
            'Struktur Contributor 12',
            'Internship Member',
            'Intern Baru',
            'Internship Member',
        ])
        ->assertDontSee('Manager lainnya')
        ->assertDontSee('Anggota lainnya')
        ->assertDontSee('Tim Pelaksana')
        ->assertSee('Manager Editorial')
        ->assertSee('Hukum tata negara')
        ->assertSee('demokrasi')
        ->assertSee('Editorial')
        ->assertSee('authors/abdul-basid-fuadi.webp')
        ->assertDontSee('Nabila Rahma')
        ->assertDontSee('Super Admin')
        ->assertDontSee('Redaksi Edulaw')
        ->assertDontSee('Kontributor Publik')
        ->assertDontSee(route('profiles.show', $publicOnlyProfile->slug), false)
        ->assertDontSee(route('profiles.show', $inactiveProfile->slug), false);

    $this->get(route('profiles.show', $publicOnlyProfile->slug))
        ->assertOk()
        ->assertSee('Kontributor Publik')
        ->assertSee('Profil publik yang tidak masuk struktur organisasi.');
});

test('about page shows the position stored on each profile', function () {
    $profile = Author::query()->create([
        'name' => 'Amirudin Nur Wahid', 'slug' => 'amirudin-nur-wahid', 'position' => 'Senior Researcher',
        'profile_type' => 'team', 'organization_group' => 'research_team', 'is_active' => true,
    ]);

    givePublishedInsight($profile);

    $this->get(route('about'))->assertOk()->assertSeeInOrder(['Amirudin Nur Wahid', 'Senior Researcher'])->assertDontSee('Junior Researcher');

    $profile->update(['position' => 'Editorial Lead']);
    $this->get(route('about'))->assertOk()->assertSeeInOrder(['Amirudin Nur Wahid', 'Editorial Lead']);
});

test('public profile never exposes the contact email', function () {
    $author = Author::query()->create([
        'name' => 'Penulis Privat', 'slug' => 'penulis-privat', 'email' => 'pribadi@example.test', 'is_active' => true,
    ]);

    $this->get(route('profiles.show', $author->slug))->assertOk()->assertDontSee('pribadi@example.test')->assertDontSee('Tautan</p>', false);

    $author->update(['social_links' => ['linkedin' => 'https://linkedin.com/in/penulis-privat']]);
    $this->get(route('profiles.show', $author->slug))->assertOk()
        ->assertSee('https://linkedin.com/in/penulis-privat', false)->assertDontSee('pribadi@example.test');
});

test('about page collapses long team groups and never repeats a founder role', function () {
    foreach (range(1, 6) as $index) {
        Author::query()->create([
            'name' => "Peneliti {$index}", 'slug' => "peneliti-{$index}", 'position' => 'Senior Researcher',
            'profile_type' => 'team', 'organization_group' => 'research_team', 'is_active' => true,
        ]);
    }
    givePublishedInsight(...Author::query()->get());
    Author::query()->create([
        'name' => 'Umi Zakia Azzahro', 'slug' => 'umi-zakia-azzahro', 'position' => 'Co-Founder',
        'profile_type' => 'director', 'is_active' => true, 'show_in_organization' => false,
    ]);

    $html = $this->get(route('about'))->assertOk()
        ->assertSee('Tampilkan 2 anggota lainnya')
        ->assertSee('aria-controls="tim-research_team"', false)
        ->getContent();

    $card = Str::betweenFirst($html, 'aria-label="Lihat profil Umi Zakia Azzahro"', '</article>');
    expect(substr_count($card, 'Co-Founder'))->toBe(1)
        ->and($card)->toContain('<h3>Umi <span class="j-call-name">Zakia</span> Azzahro</h3>');
});

test('about page shows writers and researchers only after their first published writing', function () {
    $make = fn (string $name, string $position, string $group): Author => Author::query()->create([
        'name' => $name, 'slug' => Str::slug($name), 'position' => $position,
        'profile_type' => 'team', 'organization_group' => $group, 'is_active' => true,
    ]);
    $writer = $make('Penulis Nol', 'Writer', 'writer');
    $make('Peneliti Nol', 'Senior Researcher', 'research_team');
    $make('Desainer Nol', 'Desainer Grafis', 'creative_operations');
    Author::query()->create([
        'name' => 'Manajer Nol', 'slug' => 'manajer-nol', 'position' => 'Program Manager', 'profile_type' => 'manager', 'is_active' => true,
    ]);
    $insight = givePublishedInsight($writer);
    $insight->update(['status' => 'draft', 'published_at' => null]);

    $this->get(route('about'))->assertOk()
        ->assertSee('Desainer Nol')->assertSee('Manajer Nol')
        ->assertDontSee('Penulis Nol')->assertDontSee('Peneliti Nol');
    $this->get(route('profiles.show', $writer->slug))->assertOk();

    $insight->update(['status' => 'published', 'published_at' => now()->subDay()]);

    $this->get(route('about'))->assertOk()->assertSee('Penulis Nol')->assertDontSee('Peneliti Nol');
});
