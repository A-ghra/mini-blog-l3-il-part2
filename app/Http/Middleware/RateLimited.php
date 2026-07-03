<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limitation du débit ciblée (IP + méthode + chemin).
 * À utiliser uniquement sur les endpoints sensibles (POST login, API auth…).
 *
 * Usage :
 *   middleware('rate.limited:10,1')        — 10 requêtes/min, POST/PUT/PATCH/DELETE seulement
 *   middleware('rate.limited:60,1,GET')  — inclure aussi les GET (rare)
 */
class RateLimited
{
    public function __construct(private RateLimiter $limiter) {}

    public function handle(Request $request, Closure $next, int $maxAttempts = 60, int $decayMinutes = 1, string $methods = 'POST|PUT|PATCH|DELETE'): Response
    {
        $allowedMethods = $methods === '*' ? null : explode('|', $methods);

        if ($allowedMethods !== null && ! in_array($request->method(), $allowedMethods, true)) {
            return $next($request);
        }

        $key = sprintf(
            'rate_limit:%s:%s:%s',
            $request->ip(),
            $request->method(),
            $request->path()
        );

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = $this->limiter->availableIn($key);

            return response()
                ->view('errors.429', ['retryAfter' => $retryAfter], 429)
                ->header('Retry-After', (string) $retryAfter);
        }

        $this->limiter->hit($key, $decayMinutes * 60);

        return $next($request);
    }
}
