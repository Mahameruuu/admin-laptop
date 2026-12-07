<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua respons:
 * - CSP: hanya script/style/gambar dari server sendiri (mencegah XSS dari luar),
 * - anti clickjacking, anti MIME sniffing, tanpa info versi PHP,
 * - halaman admin tidak disimpan di cache browser (aman setelah logout).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        $self = "'self'";
        $script = [$self];
        $connect = [$self];

        // Saat development dengan "npm run dev", izinkan server Vite lokal.
        if (Vite::isRunningHot()) {
            $hot = rtrim((string) @file_get_contents(public_path('hot')));
            $ws = preg_replace('#^http#', 'ws', $hot);
            $script[] = $hot;
            $connect[] = $hot;
            $connect[] = $ws;
        }

        $csp = implode('; ', [
            "default-src $self",
            'script-src '.implode(' ', $script),
            // 'unsafe-inline' untuk style diperlukan oleh ApexCharts (style di elemen grafik).
            "style-src $self 'unsafe-inline'".(Vite::isRunningHot() ? ' '.$script[1] : ''),
            "img-src $self data:",
            "font-src $self",
            'connect-src '.implode(' ', $connect),
            "object-src 'none'",
            "base-uri $self",
            "form-action $self",
            "frame-ancestors 'none'",
        ]);

        $headers = [
            'Content-Security-Policy' => $csp,
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        if ($request->user()) {
            $headers['Cache-Control'] = 'no-store, private';
            $headers['Pragma'] = 'no-cache';
        }

        foreach ($headers as $key => $value) {
            if (! $response->headers->has($key) || $key === 'Cache-Control') {
                $response->headers->set($key, $value);
            }
        }

        return $response;
    }
}
