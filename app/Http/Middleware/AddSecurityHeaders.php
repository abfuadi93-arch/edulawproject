<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = [
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        // Hanya untuk halaman: pada berkas PDF, aturan object-src dapat mengganggu penampil bawaan peramban.
        if (str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html')) {
            $headers['Content-Security-Policy'] = "base-uri 'self'; form-action 'self'; frame-ancestors 'self'; object-src 'none'".($request->isSecure() ? '; upgrade-insecure-requests' : '');
        }

        header_remove('X-Powered-By');

        // Enam bulan, tanpa subdomain: subdomain lain belum tentu memakai HTTPS.
        if ($request->isSecure() && app()->isProduction()) {
            $headers['Strict-Transport-Security'] = 'max-age=15552000';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
