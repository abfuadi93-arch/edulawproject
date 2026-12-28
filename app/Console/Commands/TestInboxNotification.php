<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TestInboxNotification extends Command
{
    protected $signature = 'edulaw:test-inbox';

    protected $description = 'Kirim surel uji ke alamat penerima pemberitahuan formulir';

    public function handle(): int
    {
        $recipient = config('edulaw.notifications.inbox');
        $mailer = config('mail.default');

        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->error('Alamat penerima belum valid. Isi EDULAW_INBOX_EMAIL di berkas .env.');

            return self::FAILURE;
        }

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->error("Situs belum mengirim surel sungguhan (MAIL_MAILER={$mailer}). Atur SMTP di berkas .env.");

            return self::FAILURE;
        }

        try {
            Mail::raw('Surel uji: pemberitahuan formulir Edulaw Project berfungsi.', fn ($message) => $message->to($recipient)->subject('[Uji] Pemberitahuan formulir Edulaw'));
        } catch (Throwable $exception) {
            $this->error('Pengiriman gagal: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Surel uji dikirim ke {$recipient}. Periksa kotak masuk dan folder spam.");

        return self::SUCCESS;
    }
}
