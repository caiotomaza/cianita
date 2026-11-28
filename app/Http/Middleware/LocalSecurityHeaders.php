<?php

namespace App\Http\Middleware;

use App\Support\LocalHttpPolicy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class LocalSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = LocalHttpPolicy::permits($request->getHost())
            ? $next($request)
            : new Response('Origem não habilitada.', 403, ['Content-Type' => 'text/plain; charset=UTF-8']);

        foreach (LocalHttpPolicy::headers() as $name => $value) {
            $response->headers->set($name, $value);
        }
        if ($request->isSecure()) {
            foreach ($response->headers->getCookies() as $cookie) {
                $response->headers->setCookie($cookie->withSecure(true));
            }
        }

        return $response;
    }
}
