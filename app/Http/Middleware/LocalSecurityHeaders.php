<?php

namespace App\Http\Middleware;

use App\Support\LocalHttpPolicy;
use App\Support\LoginSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class LocalSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = $request->is('/') ? base64_encode(random_bytes(24)) : null;
        $request->attributes->set('editor_style_nonce', $nonce);
        $response = LocalHttpPolicy::permits($request->getHost())
            ? $next($request)
            : new Response('Origem não habilitada.', 403, ['Content-Type' => 'text/plain; charset=UTF-8']);

        foreach (LocalHttpPolicy::headers() as $name => $value) {
            if ($nonce !== null && $name === 'Content-Security-Policy') {
                $value = str_replace("style-src 'self';", "style-src 'self' 'nonce-{$nonce}';", $value);
            }
            $response->headers->set($name, $value);
        }
        foreach ($response->headers->getCookies() as $cookie) {
            if ($request->hasSession() && $cookie->getName() === config('session.cookie') && ! $cookie->isCleared()) {
                $cookie = $cookie->withExpires(LoginSession::cookieExpiry(
                    $request->session()->get(LoginSession::KEY),
                    now()->timestamp,
                    (int) config('session.idle_lifetime'),
                ));
            }
            if ($request->isSecure()) {
                $cookie = $cookie->withSecure(true);
            }
            $response->headers->setCookie($cookie);
        }

        return $response;
    }
}
