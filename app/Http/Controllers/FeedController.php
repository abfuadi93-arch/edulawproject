<?php

namespace App\Http\Controllers;

use App\Models\Insight;
use Illuminate\Http\Response;

class FeedController extends Controller
{
    /** Umpan RSS berisi ringkasan 20 tulisan terbaru; teks lengkap tetap dibaca di situs. */
    public function __invoke(): Response
    {
        $insights = Insight::query()
            ->with(['authors', 'legalFields'])
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return response()
            ->view('feed', compact('insights'))
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=900');
    }
}
