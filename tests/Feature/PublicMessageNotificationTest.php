<?php

use App\Console\Commands\SummarizeErrors;
use App\Mail\PublicMessageReceived;
use App\Models\CollaborationSubmission;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Mail;

test('the team is notified about contact and collaboration messages', function () {
    Mail::fake();
    config(['edulaw.notifications.inbox' => 'tim@example.test']);

    $this->post(route('contact.store'), ['name' => 'Pembaca', 'email' => 'pembaca@example.test', 'subject' => 'Tanya', 'message' => 'Halo.'])->assertSessionHasNoErrors();
    $this->post(route('collaboration.store'), ['name' => 'Mitra', 'institution' => 'Kampus', 'email' => 'mitra@example.test', 'phone' => '0812', 'collaboration_type' => 'Diskusi Publik', 'message' => 'Usulan.'])->assertSessionHasNoErrors();

    Mail::assertSent(PublicMessageReceived::class, 2);
    Mail::assertSent(PublicMessageReceived::class, fn ($mail): bool => $mail->hasTo('tim@example.test') && $mail->hasReplyTo('mitra@example.test') && $mail->hasSubject('[Pengajuan Kolaborasi] Diskusi Publik – Mitra'));
});

test('the notification escapes visitor input and links to the admin record', function () {
    $entry = ContactMessage::query()->create(['name' => '<b>X</b>', 'email' => 'x@example.test', 'subject' => 'Tanya', 'message' => "Baris satu\n<script>alert(1)</script>", 'status' => 'new']);

    (new PublicMessageReceived($entry))
        ->assertDontSeeInHtml('<script>', false)
        ->assertSeeInHtml('&lt;b&gt;X&lt;/b&gt;', false)
        ->assertSeeInHtml('/admin/contact-messages/'.$entry->id.'/edit', false)
        ->assertSeeInText('Baris satu');
});

test('a mail failure never loses the message', function () {
    config(['edulaw.notifications.inbox' => 'tim@example.test', 'mail.default' => 'rusak']);

    $this->post(route('collaboration.store'), ['name' => 'Mitra', 'institution' => 'Kampus', 'email' => 'mitra@example.test', 'phone' => '0812', 'collaboration_type' => 'Diskusi Publik', 'message' => 'Usulan.'])
        ->assertRedirect(route('collaboration.index'));
    expect(CollaborationSubmission::query()->count())->toBe(1);
});

test('the error summary removes personal data', function () {
    $line = 'SQLSTATE[42000] [1226] User \'u815_app\' has exceeded the \'max_user_connections\' resource (Connection: mysql, SQL: insert into x values (budi@example.test)) {"exception":"..."}';

    expect(SummarizeErrors::sanitize($line))->toBe('SQLSTATE[42000] [1226] User [nilai] has exceeded the [nilai] resource')
        ->and(SummarizeErrors::sanitize('Gagal untuk budi@example.test di /home/u8/situs/app/Foo.php'))->toBe('Gagal untuk [surel] di Foo.php');
    $this->artisan('edulaw:test-inbox')->expectsOutputToContain('MAIL_MAILER=array')->assertFailed();
});
