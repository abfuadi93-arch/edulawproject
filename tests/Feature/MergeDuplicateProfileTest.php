<?php

use App\Models\Author;
use App\Models\Insight;
use App\Models\User;

test('the duplicate profile is merged into the one linked to an account', function () {
    $user = User::query()->create(['name' => 'Fadila', 'email' => 'fadila@example.test', 'password' => 'rahasia-uji']);
    $old = Author::query()->create(['name' => 'Fadila Sharfina', 'slug' => 'fadila-sharfina', 'is_active' => true, 'show_in_organization' => true, 'profile_type' => 'team']);
    $kept = Author::query()->create(['name' => 'Fadila Sharfina', 'slug' => 'fadila-sharfina-2', 'user_id' => $user->id, 'is_active' => true, 'show_in_organization' => false, 'profile_type' => 'team']);
    $insights = collect(['a', 'b', 'c'])->map(fn (string $slug): Insight => Insight::query()->create(['title' => $slug, 'slug' => $slug, 'content' => 'x', 'status' => 'published']));
    $old->insights()->sync([$insights[0]->id, $insights[1]->id]);
    $kept->insights()->sync([$insights[1]->id, $insights[2]->id]);

    $migration = require database_path('migrations/2026_12_28_000003_merge_duplicate_fadila_profile.php');
    $migration->up();
    $migration->up();

    expect($kept->refresh()->slug)->toBe('fadila-sharfina')
        ->and($kept->show_in_organization)->toBeTrue()
        ->and($kept->insights()->count())->toBe(3)
        ->and($old->refresh()->is_active)->toBeFalse();

    $this->get('/profil/fadila-sharfina-2')->assertRedirect('/profil/fadila-sharfina');
    $this->get('/profil/fadila-sharfina')->assertOk();
});
