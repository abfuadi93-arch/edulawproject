<?php

use App\Filament\Resources\ProgramSubscribers\Pages\ListProgramSubscribers;
use App\Mail\ProgramSubscriptionConfirmed;
use App\Models\Program;
use App\Models\ProgramSubscriber;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    config(['edulaw.program_notifications.enabled' => true]);
    Mail::fake();
});

function makeProgram(string $name, $date, array $extra = []): Program
{
    return Program::query()->create(['name' => $name, 'slug' => str($name)->slug(), 'event_date' => $date, 'publication_status' => 'published', ...$extra]);
}

it('replaces the zero figure with the notification form when no program is active', function () {
    makeProgram('Kelas Lama', now()->subMonth(), ['featured' => true]);

    $this->get(route('programs.index'))
        ->assertOk()
        ->assertDontSee('Program aktif')
        ->assertDontSee('Program utama')
        ->assertSeeInOrder(['Beri tahu saya saat program berikutnya dibuka', 'Program terdahulu', 'Kelas Lama'])
        ->assertDontSee('checked', false);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['Beri tahu saya saat program berikutnya dibuka', 'Kelas Lama', 'Program terdahulu']);
});

it('shows active programs instead of the form when one is scheduled', function () {
    makeProgram('Kelas Lama', now()->subMonth());
    makeProgram('Kelas Baru', now()->addWeek());

    $this->get(route('programs.index'))
        ->assertSeeInOrder(['Program aktif', '1 program', 'Kelas Baru', 'Program terdahulu', 'Kelas Lama'])
        ->assertDontSee('data-program-notify', false);
    $this->get(route('home'))->assertSee('Kelas Baru')->assertDontSee('data-program-notify', false)->assertDontSee('Program terdahulu');
});

it('keeps the form closed until email delivery is enabled', function () {
    config(['edulaw.program_notifications.enabled' => false]);

    $this->get(route('home'))->assertOk()->assertDontSee('data-program-notify', false);
    $this->get(route('programs.index'))->assertOk()->assertDontSee('data-program-notify', false)->assertDontSee('Program aktif');
    $this->post(route('program-subscriptions.store'), ['email' => 'a@example.test', 'consent' => '1'])->assertNotFound();
});

it('stores one consented subscriber and sends one confirmation', function () {
    foreach (['Pembaca@Example.test', ' pembaca@example.test '] as $email) {
        $this->post(route('program-subscriptions.store'), ['email' => $email, 'consent' => '1', 'source' => 'home'])
            ->assertRedirect(route('home').'#beri-tahu-program')
            ->assertSessionHas('program_subscription_status');
    }

    expect(ProgramSubscriber::query()->pluck('email')->all())->toBe(['pembaca@example.test']);
    Mail::assertSent(ProgramSubscriptionConfirmed::class, 1);
    Mail::assertSent(ProgramSubscriptionConfirmed::class, function ($mail): bool {
        $mail->assertSeeInHtml('Berhenti berlangganan')->assertSeeInText($mail->subscriber->unsubscribeUrl());

        return $mail->hasTo('pembaca@example.test');
    });
});

it('rejects invalid email addresses and missing consent', function (array $input, string $field) {
    $this->post(route('program-subscriptions.store'), $input)->assertSessionHasErrorsIn('programSubscription', [$field]);

    expect(ProgramSubscriber::query()->count())->toBe(0);
})->with([
    'email kosong' => [['consent' => '1'], 'email'],
    'email salah' => [['email' => 'bukan-email', 'consent' => '1'], 'email'],
    'email larik' => [['email' => ['a@example.test'], 'consent' => '1'], 'email'],
    'tanpa persetujuan' => [['email' => 'a@example.test'], 'consent'],
]);

it('limits repeated submissions', function () {
    foreach (range(1, 5) as $n) {
        $this->post(route('program-subscriptions.store'), ['email' => "p{$n}@example.test", 'consent' => '1']);
    }

    $this->post(route('program-subscriptions.store'), ['email' => 'p6@example.test', 'consent' => '1'])
        ->assertSessionHasErrorsIn('programSubscription', ['email']);
    expect(ProgramSubscriber::query()->count())->toBe(5);
});

it('unsubscribes only through a signed link and after confirmation', function () {
    $subscriber = ProgramSubscriber::query()->create(['email' => 'a@example.test', 'consented_at' => now(), 'confirmation_sent_at' => now()]);

    $this->get('/program/pemberitahuan/'.$subscriber->id.'/berhenti')->assertForbidden();
    $this->get($subscriber->unsubscribeUrl())->assertOk()->assertSee('Ya, Berhenti Berlangganan');
    expect($subscriber->fresh()->unsubscribed_at)->toBeNull();

    $this->post($subscriber->unsubscribeUrl())->assertRedirect();
    expect($subscriber->fresh()->unsubscribed_at)->not->toBeNull();
    $this->get($subscriber->unsubscribeUrl())->assertSee('Anda sudah berhenti berlangganan');

    $this->post(route('program-subscriptions.store'), ['email' => 'a@example.test', 'consent' => '1']);
    expect($subscriber->fresh()->unsubscribed_at)->toBeNull();
});

it('exports only active subscribers with their unsubscribe links', function () {
    ProgramSubscriber::query()->create(['email' => 'aktif@example.test', 'consented_at' => now()]);
    ProgramSubscriber::query()->create(['email' => 'berhenti@example.test', 'consented_at' => now(), 'unsubscribed_at' => now()]);
    $user = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password', 'is_active' => true]);
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $this->actingAs($user);

    $page = Livewire::test(ListProgramSubscribers::class)->assertOk()->assertSee('aktif@example.test');
    ob_start();
    $page->instance()->exportActive()->sendContent();
    $csv = ob_get_clean();

    expect($csv)->toContain('aktif@example.test')->toContain('signature=')->not->toContain('berhenti@example.test');
});
