<?php

namespace App\Http\Controllers;

use App\Mail\ProgramSubscriptionConfirmed;
use App\Models\ProgramSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class ProgramSubscriptionController extends Controller
{
    public const ERROR_BAG = 'programSubscription';

    public const FRAGMENT = 'beri-tahu-program';

    public function store(Request $request): RedirectResponse
    {
        abort_unless(ProgramSubscriber::formEnabled(), 404);

        $email = $request->input('email');
        $input = ['email' => is_string($email) ? Str::lower(trim($email)) : null, 'consent' => $request->input('consent')];
        $validator = Validator::make($input, [
            'email' => ['required', 'email:rfc', 'max:255'],
            'consent' => ['accepted'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Alamat email tidak valid.',
            'email.max' => 'Alamat email terlalu panjang.',
            'consent.accepted' => 'Centang persetujuan agar kami boleh mengirim email kepada Anda.',
        ]);

        if ($validator->fails()) {
            return $this->backToForm($request)
                ->withErrors($validator, self::ERROR_BAG)
                ->withInput(['email' => $input['email']]);
        }

        $subscriber = ProgramSubscriber::query()->createOrFirst(['email' => $input['email']], ['consented_at' => now()]);

        if ($subscriber->unsubscribed_at !== null) {
            $subscriber->update(['consented_at' => now(), 'unsubscribed_at' => null, 'confirmation_sent_at' => null]);
        }

        if ($subscriber->confirmation_sent_at === null) {
            $this->sendConfirmation($subscriber);
        }

        // Pesan selalu sama agar formulir tidak membocorkan email yang sudah terdaftar.
        return $this->backToForm($request)
            ->with('program_subscription_status', 'Terima kasih. Kami akan mengirim email saat program berikutnya dibuka.');
    }

    public function confirmUnsubscribe(ProgramSubscriber $subscriber): View
    {
        return view('program-subscriptions.unsubscribe', [
            'subscriber' => $subscriber,
            'actionUrl' => $subscriber->unsubscribeUrl(),
        ]);
    }

    public function unsubscribe(ProgramSubscriber $subscriber): RedirectResponse
    {
        if ($subscriber->unsubscribed_at === null) {
            $subscriber->update(['unsubscribed_at' => now()]);
        }

        return redirect()->to($subscriber->unsubscribeUrl());
    }

    private function sendConfirmation(ProgramSubscriber $subscriber): void
    {
        try {
            Mail::to($subscriber->email)->send(new ProgramSubscriptionConfirmed($subscriber));
            $subscriber->update(['confirmation_sent_at' => now()]);
        } catch (Throwable $exception) {
            // Pendaftaran tetap tersimpan; email dicoba lagi bila orang yang sama mendaftar ulang.
            report($exception);
        }
    }

    private function backToForm(Request $request): RedirectResponse
    {
        $route = $request->input('source') === 'home' ? 'home' : 'programs.index';

        return redirect()->to(route($route).'#'.self::FRAGMENT);
    }
}
