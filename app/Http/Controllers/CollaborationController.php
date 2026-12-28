<?php

namespace App\Http\Controllers;

use App\Mail\PublicMessageReceived;
use App\Models\CollaborationSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CollaborationController extends Controller
{
    public function index(): View
    {
        return view('pages.collaboration');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'institution' => ['required', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'collaboration_type' => ['required', 'string', 'max:100'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'konfirmasi_robot' => ['prohibited'],
        ], [
            'konfirmasi_robot.prohibited' => 'Pengajuan belum terkirim. Muat ulang halaman, lalu coba lagi.',
        ], [
            'phone' => 'nomor WhatsApp',
            'institution' => 'instansi',
        ]);

        $submission = CollaborationSubmission::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'institution' => $validated['institution'],
            'position' => $validated['position'] ?? null,
            'collaboration_type' => $validated['collaboration_type'],
            'subject' => $validated['subject'] ?? null,
            'message' => $validated['message'],
            'status' => 'new',
        ]);

        PublicMessageReceived::notifyTeam($submission);

        return redirect()
            ->route('collaboration.index')
            ->with('status', 'Pengajuan kolaborasi berhasil dikirim. Tim Edulaw akan meninjau dan menindaklanjuti pengajuan Anda.');
    }
}
