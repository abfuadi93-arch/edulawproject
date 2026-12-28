<?php

namespace App\Mail;

use App\Filament\Resources\CollaborationSubmissions\CollaborationSubmissionResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\CollaborationSubmission;
use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/** Pemberitahuan kepada tim saat formulir Kontak atau Kolaborasi terkirim. */
class PublicMessageReceived extends Mailable
{
    use Queueable;

    public function __construct(public ContactMessage|CollaborationSubmission $entry) {}

    /** Dikirim setelah respons; pesan tetap tersimpan walaupun surel gagal. */
    public static function notifyTeam(ContactMessage|CollaborationSubmission $entry): void
    {
        $recipient = config('edulaw.notifications.inbox');

        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        \Illuminate\Support\defer(function () use ($recipient, $entry): void {
            try {
                Mail::to($recipient)->send(new self($entry));
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }

    public function envelope(): Envelope
    {
        $topic = Str::squish((string) ($this->entry->subject ?: $this->entry->collaboration_type));

        return new Envelope(
            replyTo: [new Address($this->entry->email, $this->entry->name)],
            subject: Str::limit('['.$this->kind().'] '.$topic.' – '.Str::squish($this->entry->name), 150),
        );
    }

    public function content(): Content
    {
        $resource = $this->entry instanceof ContactMessage ? ContactMessageResource::class : CollaborationSubmissionResource::class;

        return new Content(
            view: 'mail.public-message-received',
            text: 'mail.public-message-received-text',
            with: [
                'kind' => $this->kind(),
                'details' => collect([
                    'Nama' => $this->entry->name,
                    'Instansi' => $this->entry->institution,
                    'Email' => $this->entry->email,
                    'WhatsApp' => $this->entry->phone,
                    'Jenis' => $this->entry->collaboration_type,
                    'Subjek' => $this->entry->subject,
                ])->filter()->all(),
                'body' => $this->entry->message,
                'adminUrl' => $resource::getUrl('edit', ['record' => $this->entry], panel: 'admin'),
            ],
        );
    }

    private function kind(): string
    {
        return $this->entry instanceof ContactMessage ? 'Pesan Kontak' : 'Pengajuan Kolaborasi';
    }
}
