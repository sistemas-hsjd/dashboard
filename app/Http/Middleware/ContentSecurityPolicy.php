<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class ContentSecurityPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(24));
        $request->attributes->set('csp_nonce', $nonce);
        Vite::useCspNonce($nonce);
        $response = $next($request);
        $directives = [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'nonce-{$nonce}'"],
            'script-src-attr' => ["'none'"],
            'style-src' => ["'self'", "'nonce-{$nonce}'", 'https://fonts.googleapis.com'],
            'img-src' => ["'self'", 'data:', 'blob:'],
            'font-src' => ["'self'", 'data:', 'https://fonts.gstatic.com'],
            'connect-src' => ["'self'"],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'self'"],
        ];

        if ($request->routeIs('login')) {
            $directives['img-src'] = ["'self'"];
            $directives['font-src'] = ["'self'"];
            $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
            $response->headers->set('X-XSS-Protection', '0');
        }

        $cluster = config('broadcasting.connections.pusher.options.cluster');
        if (is_string($cluster) && preg_match('/^[a-z0-9-]+$/', $cluster)) {
            $directives['connect-src'][] = 'wss://ws-'.$cluster.'.pusher.com';
        }

        // Allow only the configured Vite development server, and only locally.
        if (app()->environment('local') && is_file(public_path('hot'))) {
            $url = parse_url(trim(file_get_contents(public_path('hot'))));
            if ($url && isset($url['scheme'], $url['host']) && in_array($url['scheme'], ['http', 'https'], true)) {
                $host = $url['host'].(isset($url['port']) ? ':'.$url['port'] : '');
                $origin = $url['scheme'].'://'.$host;
                $directives['script-src'][] = $origin;
                $directives['style-src'][] = $origin;
                $directives['connect-src'][] = $origin;
                $directives['connect-src'][] = ($url['scheme'] === 'https' ? 'wss' : 'ws').'://'.$host;
            }
        }

        $policy = collect($directives)->map(fn ($sources, $directive) => $directive.' '.implode(' ', $sources))->implode('; ');
        $response->headers->set('Content-Security-Policy', $policy);
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
