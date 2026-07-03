<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware de contrôle des rôles (Admin, Gestionnaire, Client).
 * Usage : middleware('role:admin') ou middleware('role:manager,admin')
 */
class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $allowed = array_map(
            fn (string $role) => UserRole::tryFrom($role)?->value ?? $role,
            $roles
        );

        if (! $user->hasRole(...$allowed)) {
            abort(403, 'Accès non autorisé.');
        }

        return $next($request);
    }
}
