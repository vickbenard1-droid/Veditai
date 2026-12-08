<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cross-Origin-Opener-Policy & Cross-Origin-Embedder-Policy
 * Required for SharedArrayBuffer support in browsers (FFmpeg.wasm).
 */
class CrossOriginIsolation
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        // Apply only to web routes, not JSON APIs
        if (!$request->is('api/*')) {
            $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
            $response->headers->set('Cross-Origin-Embedder-Policy', 'credentialless');
        }

        return $response;
    }
}

