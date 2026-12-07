<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Filament Admin panel and Livewire endpoints manage their own scripts and styles; do not block or inject CSP nonces
        if ($request->is('admin*') || $request->is('livewire*')) {
            /** @var Response $response */
            $response = $next($request);
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
            $response->headers->set('X-Content-Type-Options', 'nosniff');
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
            return $response;
        }

        // 2. Generate unique per-request cryptographic nonce for public web routes
        $nonce = base64_encode(random_bytes(16));
        view()->share('csp_nonce', $nonce);
        app()->instance('csp_nonce', $nonce);

        try {
            \Illuminate\Support\Facades\Vite::useCspNonce($nonce);
        } catch (\Throwable) {
            // Safe fallback if Vite helper is unavailable
        }

        /** @var Response $response */
        $response = $next($request);

        // Allow Vite development server and Alpine.js expression evaluation
        $connectSrc = "'self' ws: wss: http://localhost:* http://127.0.0.1:*";
        $scriptSrc = "'self' 'nonce-{$nonce}' 'unsafe-eval' 'unsafe-inline'";
        $styleSrc = "'self' 'nonce-{$nonce}' 'unsafe-inline'";
        $formAction = $request->is('points/checkout*') ? "'self' https:" : "'self'";

        // 3. Strict Content Security Policy for Frontend
        $csp = implode('; ', [
            "default-src 'self'",
            "script-src {$scriptSrc}",
            "style-src {$styleSrc}",
            "font-src 'self' data:",
            "img-src 'self' data: blob:",
            "connect-src {$connectSrc}",
            "worker-src 'self'",
            "manifest-src 'self'",
            "frame-ancestors 'none'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action {$formAction}",
        ]);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set(
            'Referrer-Policy',
            $request->is('points/checkout*') ? 'origin' : 'strict-origin-when-cross-origin'
        );
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('X-XSS-Protection', '0');

        return $response;
    }
}
