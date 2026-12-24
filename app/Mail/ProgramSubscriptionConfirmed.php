<?php

namespace App\Mail;

use App\Models\ProgramSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class ProgramSubscriptionConfirmed extends Mailable
{
    use Queueable;

    public function __construct(public ProgramSubscriber $subscriber) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Anda akan diberi tahu saat program Edulaw berikutnya dibuka');
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.$this->subscriber->unsubscribeUrl().'>']);
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.program-subscription-confirmed',
            text: 'mail.program-subscription-confirmed-text',
            with: ['unsubscribeUrl' => $this->subscriber->unsubscribeUrl()],
        );
    }
}
