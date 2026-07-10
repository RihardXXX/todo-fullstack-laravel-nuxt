<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Force every API request to be treated as JSON so that framework-level
 * exceptions (notably AuthenticationException, which is handled before the
 * custom render callbacks) return a 401 JSON body instead of redirecting to
 * a non-existent "login" route.
 */
class ForceJsonResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
