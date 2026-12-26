<?php

use App\Filament\Resources\Insights\InsightResource\Pages\EditInsight;
use App\Models\Insight;
use App\Models\InsightContentRevision;
use App\Models\User;
use App\Services\FootnoteHtml;
use App\Services\InsightFootnoteService;
use App\Services\InsightRevisionService;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function footnoteAdmin(): User
{
    test()->seed(RolePermissionSeeder::class);
    $user = User::create(['name' => 'Footnote editor', 'email' => 'footnote-integrity@example.test', 'password' => 'password', 'is_active' => true]);
    $user->assignRole('super_admin');
    test()->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    return $user;
}

test('invalid UUID duplicate empty and orphan content cannot be saved', function () {
    $id = (string) Str::uuid();
    foreach ([
        '<sup data-footnote-id="invalid" data-footnote-content="Isi">1</sup>',
        '<sup data-footnote-id="'.$id.'">1</sup>',
        '<sup data-footnote-id="'.$id.'" data-footnote-content=" ">1</sup>',
        '<sup data-footnote-id="'.$id.'" data-footnote-content="Isi">1</sup><sup data-footnote-id="'.$id.'" data-footnote-content="Isi">2</sup>',
        '<sup data-footnote-id="'.$id.'" data-footnote-content="&amp;nbsp;">1</sup>',
        '<span data-footnote-content="Isi">Tidak ada penanda</span>',
    ] as $html) {
        expect(fn () => app(InsightFootnoteService::class)->validate($html))->toThrow(ValidationException::class);
    }
});

test('sanitizer only allows emphasis and safe links and autolinks plain URLs', function () {
    $result = FootnoteHtml::clean('<b>Bold</b> <i>Judul</i> <a href="javascript:alert(1)">bad</a><script>bad()</script><a href="https://example.test/?a=1&amp;b=2" onclick="evil()">Sumber</a>', true);
    expect($result)->toContain('<em>Judul</em>', 'href="https://example.test/?a=1&amp;b=2"')
        ->not->toContain('<b>', '<i>', 'javascript:', '<script', 'onclick');
    expect(FootnoteHtml::clean('URL https://example.test/?a=1&b=2.', true))
        ->toContain('href="https://example.test/?a=1&amp;b=2"')
        ->not->toContain('&amp;amp;');
});

test('explicit deletion removes both sides while ordinary missing marker rejects entire form save', function () {
    footnoteAdmin();
    Storage::fake('public');
    Storage::disk('public')->put('insights/cover.png', UploadedFile::fake()->image('cover.png')->getContent());
    $id = (string) Str::uuid();
    $article = Insight::create(['cover_image' => 'insights/cover.png', 'title' => 'Naskah asli', 'slug' => 'naskah-asli', 'content' => '<p>Isi<sup data-footnote-id="'.$id.'">1</sup></p>', 'status' => 'published', 'published_at' => now()->subDay()]);
    $article->footnotes()->create(['uuid' => $id, 'content' => '<em>Catatan lama</em>', 'sort_order' => 1]);
    Livewire::test(EditInsight::class, ['record' => $article->id])
        ->set('data.title', 'Judul yang harus dibatalkan')
        ->set('data.content', '<p>Penanda hilang</p>')
        ->call('save')
        ->assertHasErrors(['data.content']);
    expect($article->fresh()->title)->toBe('Naskah asli')
        ->and($article->footnotes()->count())->toBe(1)
        ->and(InsightContentRevision::count())->toBe(0);

    Livewire::test(EditInsight::class, ['record' => $article->id])
        ->set('data.content', '<p>Penghapusan eksplisit</p><span hidden data-footnote-deleted-id="'.$id.'"></span>')
        ->call('save')
        ->assertHasNoErrors();

    expect($article->footnotes()->count())->toBe(0)
        ->and($article->fresh()->content)->not->toContain('data-footnote-deleted-id')
        ->and(InsightContentRevision::count())->toBe(1);
});

test('published revisions restore content and notes and retain the version replaced and immutable slug', function () {
    $user = footnoteAdmin();
    $id = (string) Str::uuid();
    $article = Insight::create(['title' => 'Sebelum', 'slug' => 'slug-tetap', 'content' => '<p>Awal<sup data-footnote-id="'.$id.'">1</sup></p>', 'status' => 'published', 'published_at' => now()->subDay()]);
    $article->footnotes()->create(['uuid' => $id, 'content' => 'Referensi asli', 'sort_order' => 1]);
    $service = app(InsightRevisionService::class);
    $revision = $service->capture($article);
    $article->update(['title' => 'Sesudah', 'content' => '<p>Sesudah</p>']);
    $article->footnotes()->delete();
    $service->restore($article, $revision, $user);
    expect($article->fresh()->title)->toBe('Sebelum')
        ->and($article->fresh()->slug)->toBe('slug-tetap')
        ->and($article->footnotes()->first()->content)->toBe('Referensi asli')
        ->and(InsightContentRevision::count())->toBe(2);
    expect(fn () => $article->fresh()->update(['slug' => 'slug-berubah']))->toThrow(ValidationException::class);
    expect($article->fresh()->slug)->toBe('slug-tetap');
});

test('another article cannot borrow a footnote or a revision', function () {
    $user = footnoteAdmin();
    $article = Insight::create(['title' => 'Satu', 'slug' => 'satu', 'content' => '<p>Teks</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
    $id = (string) Str::uuid();
    $article->footnotes()->create(['uuid' => $id, 'content' => 'Isi', 'sort_order' => 1]);
    $other = Insight::create(['title' => 'Dua', 'slug' => 'dua']);
    expect(fn () => app(InsightFootnoteService::class)->validate('<sup data-footnote-id="'.$id.'" data-footnote-content="Isi">1</sup>', $other))->toThrow(ValidationException::class);
    expect(fn () => app(InsightRevisionService::class)->restore($other, app(InsightRevisionService::class)->capture($article), $user))->toThrow(HttpException::class);
});

test('legacy note bodies remain unchanged when editor simply reloads and saves', function () {
    $id = (string) Str::uuid();
    $article = Insight::create(['title' => 'Lama', 'slug' => 'lama', 'content' => '<sup data-footnote-id="'.$id.'">1</sup>']);
    $note = $article->footnotes()->create(['uuid' => $id, 'content' => 'Buku & sumber <b>lama</b>', 'sort_order' => 1]);
    $service = app(InsightFootnoteService::class);
    $article->update(['content' => $service->forEditor($article)]);
    $service->sync($article);
    expect($note->fresh()->content)->toBe('Buku & sumber <b>lama</b>');
});

test('a no-op editor save does not claim a content revision date', function () {
    $id = (string) Str::uuid();
    $article = Insight::create(['title' => 'Tanggal tetap', 'slug' => 'tanggal-tetap', 'content' => '<p>Isi<sup class="edulaw-footnote-ref" data-footnote-id="'.$id.'" data-footnote-number="1">1</sup></p>']);
    $article->footnotes()->create(['uuid' => $id, 'content' => 'Sumber', 'sort_order' => 1]);
    $previous = $article->fresh()->load('footnotes');
    $service = app(InsightFootnoteService::class);
    $article->update(['content' => $service->forEditor($article)]);
    $service->sync($article, $previous);
    expect($article->fresh()->content_modified_at)->toBeNull();
});
