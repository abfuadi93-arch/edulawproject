<?php

use App\Filament\Auth\Pages\Register;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

test('admin registration is closed by default', function () {
    $this->get('/admin/register')->assertNotFound();
    $this->get('/admin/login')->assertOk()->assertDontSee('/admin/register');
});

test('admin registration creates inactive account pending approval', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin')->registration(Register::class));
    Route::get('/admin/register', Register::class)->name('filament.admin.auth.register');

    Livewire::test(Register::class)
        ->set('data.name', 'Pending Admin')
        ->set('data.email', 'pending-admin@example.test')
        ->set('data.password', 'secure-password-2026')
        ->set('data.passwordConfirmation', 'secure-password-2026')
        ->call('register')
        ->assertHasNoErrors();

    $user = User::query()
        ->where('email', 'pending-admin@example.test')
        ->first();

    expect($user)->not->toBeNull()
        ->and($user->is_active)->toBeFalse()
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->canAccessPanel(Filament::getPanel('admin')))->toBeFalse()
        ->and(Auth::check())->toBeFalse();

    $user->update(['is_active' => true]);

    expect($user->refresh()->canAccessPanel(Filament::getPanel('admin')))->toBeTrue();
});
