<?php

use App\Filament\Resources\Insights\InsightResource;
use App\Filament\Widgets\WritingGuideWidget;
use App\Models\User;
use App\Support\WritingGuide;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('panduan penulis hanya tampil bagi yang dapat menulis artikel', function () {
    $user = fn (string $name): User => User::query()->create(['name' => $name, 'email' => "{$name}@example.test", 'password' => 'rahasia-uji-1', 'is_active' => true]);
    $permission = Permission::findOrCreate('create insights');
    $writer = $user('penulis');
    $writer->assignRole(Role::findOrCreate('writer')->givePermissionTo($permission));

    $this->actingAs($writer);
    expect(WritingGuideWidget::canView())->toBeTrue();
    Livewire\Livewire::test(WritingGuideWidget::class)
        ->assertSee('Panduan Penulis')->assertSee('Analisis 800–1.500 kata')->assertSee('Paling banyak 200 karakter')
        ->assertSeeHtml(' open');

    $this->actingAs($user('lain'));
    expect(WritingGuideWidget::canView())->toBeFalse();
});

test('patokan ringkasan di formulir sama dengan panduan', function () {
    expect(InsightResource::EXCERPT_IDEAL)->toBe(WritingGuide::EXCERPT_IDEAL);
});
