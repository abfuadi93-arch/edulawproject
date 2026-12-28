<?php

namespace App\Http\Controllers;

use App\Mail\PublicMessageReceived;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(): View
    {
        return view('pages.contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'konfirmasi_robot' => ['prohibited'],
        ], [
            'konfirmasi_robot.prohibited' => 'Pesan belum terkirim. Muat ulang halaman, lalu coba lagi.',
        ]);

        $message = ContactMessage::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => 'new',
        ]);

        PublicMessageReceived::notifyTeam($message);

        return redirect()
            ->route('contact.index')
            ->with('status', 'Pesan berhasil dikirim. Terima kasih sudah menghubungi Edulaw Project.');
    }
}
