<?php

namespace App\Http\Middleware;

use App\Support\ExpiredOpportunities;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventStaleOpportunityPages
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // These pages contain deadline labels and counts that change at midnight WIB.
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, max-age=0, must-revalidate');

        // Berjalan setelah halaman terkirim, jadi tidak memperlambat pengunjung.
        defer(fn () => ExpiredOpportunities::closeOncePerDay());

        return $response;
    }
}
