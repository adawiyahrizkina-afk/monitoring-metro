<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class SetContentSecurityPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);

        $scriptSources = "'self' 'nonce-{$nonce}'";
        $connectSources = "'self'";

        if (Vite::isRunningHot()) {
            $hotUrl = file_get_contents(Vite::hotFile());
            if ($hotUrl === false) {
                throw new RuntimeException('Unable to read the Vite hot file for the CSP.');
            }

            $hotParts = parse_url(trim($hotUrl));
            if (! is_array($hotParts)) {
                throw new RuntimeException('The Vite hot file contains an invalid URL.');
            }

            $hotScheme = strtolower($hotParts['scheme'] ?? '');
            $hotHost = strtolower(trim($hotParts['host'] ?? '', '[]'));

            if (
                in_array($hotScheme, ['http', 'https'], true)
                && in_array($hotHost, ['localhost', '127.0.0.1', '::1'], true)
                && isset($hotParts['port'])
            ) {
                $hostForSource = str_contains($hotHost, ':') ? "[{$hotHost}]" : $hotHost;
                $viteOrigin = "{$hotScheme}://{$hostForSource}:{$hotParts['port']}";
                $webSocketScheme = $hotScheme === 'https' ? 'wss' : 'ws';
                $scriptSources .= " {$viteOrigin}";
                $connectSources .= " {$viteOrigin} {$webSocketScheme}://{$hostForSource}:{$hotParts['port']}";
            }
        }

        $response = $next($request);

        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'; script-src {$scriptSources}; script-src-attr 'none'; style-src 'self'; style-src-attr 'none'; img-src 'self' data: https://upload.wikimedia.org; font-src 'self' data:; connect-src {$connectSources}",
        );

        return $response;
    }
}
