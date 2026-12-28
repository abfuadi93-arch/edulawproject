<?php

use App\Models\CollaborationSubmission;
use App\Models\ContactMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function collaborationPayload(array $extra = []): array
{
    return ['name' => 'Mitra', 'institution' => 'Kampus', 'email' => 'mitra@example.test', 'phone' => '081234567890', 'collaboration_type' => 'Diskusi Publik', 'message' => 'Usulan kerja sama.', ...$extra];
}

test('every field on the collaboration form reaches the database', function () {
    $html = $this->get(route('collaboration.index'))->assertOk()->getContent();
    foreach (array_keys(collaborationPayload()) as $field) {
        expect($html)->toContain('name="'.$field.'"');
    }

    $this->post(route('collaboration.store'), collaborationPayload())->assertRedirect(route('collaboration.index'))->assertSessionHasNoErrors();
    expect(CollaborationSubmission::query()->sole()->only(['phone', 'institution', 'email']))
        ->toBe(['phone' => '081234567890', 'institution' => 'Kampus', 'email' => 'mitra@example.test']);
});

test('collaboration requires a phone number and ignores uploads', function () {
    Storage::fake('public');
    $this->post(route('collaboration.store'), collaborationPayload(['phone' => '']))->assertSessionHasErrors('phone');
    $this->post(route('collaboration.store'), collaborationPayload(['attachment' => UploadedFile::fake()->create('berkas.pdf', 10)]));

    expect(Storage::disk('public')->allFiles())->toBe([])
        ->and(CollaborationSubmission::query()->sole()->attachment)->toBeNull();
});

test('public forms reject filled traps and repeated submissions', function () {
    $message = ['name' => 'Pembaca', 'email' => 'pembaca@example.test', 'subject' => 'Tanya', 'message' => 'Halo.'];

    $this->post(route('contact.store'), [...$message, 'konfirmasi_robot' => 'x'])->assertSessionHasErrors('konfirmasi_robot');
    expect(ContactMessage::query()->count())->toBe(0);

    $this->post(route('contact.store'), [...$message, 'konfirmasi_robot' => ''])->assertSessionHasNoErrors();
    $this->post(route('contact.store'), $message)->assertSessionHasNoErrors();
    $this->from(route('contact.index'))->post(route('contact.store'), $message)
        ->assertRedirect(route('contact.index'))->assertSessionHasErrors('formulir');
    expect(ContactMessage::query()->count())->toBe(2);

    $this->withHeader('CF-Connecting-IP', '203.0.113.9')->post(route('contact.store'), $message)->assertSessionHasNoErrors();
    expect(ContactMessage::query()->count())->toBe(3);
});
