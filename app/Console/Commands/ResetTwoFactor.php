<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ResetTwoFactor extends Command
{
    protected $signature = 'edulaw:reset-2fa {email : Email akun yang kehilangan akses ke aplikasi autentikator}';

    protected $description = 'Matikan verifikasi dua langkah pada satu akun, misalnya bila ponselnya hilang.';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('Akun tidak ditemukan.');

            return self::FAILURE;
        }

        $user->resetTwoFactor();
        $this->info("Verifikasi dua langkah untuk {$user->email} sudah dimatikan. Minta pemiliknya menyalakannya lagi.");

        return self::SUCCESS;
    }
}
