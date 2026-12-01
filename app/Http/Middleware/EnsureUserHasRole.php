<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Connecté via la table / guard "admin" du premier projet
        if (Auth::guard('admin')->check()) {
            return $next($request);
        }

        // Connecté via la table "users" du second projet
        $user = $request->user();
        if ($user && in_array($user->role, $roles, true)) {
            return $next($request);
        }

        if (! $user && ! Auth::guard('admin')->check()) {
            return redirect()->route('login');
        }

        abort(403, 'Accès non autorisé.');
    }
}
