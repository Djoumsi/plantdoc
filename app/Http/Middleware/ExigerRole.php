<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage : ->middleware('role:ADMIN,EXPERT'). Les visiteurs sans compte n'ont jamais accès.
 */
class ExigerRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $utilisateur = $request->user();
        if (! $utilisateur || $utilisateur->estInvite()) {
            return redirect()->route('login')->with('error', 'Veuillez vous connecter.');
        }
        if (! in_array($utilisateur->role->value, $roles, true)) {
            abort(403, 'Accès réservé.');
        }

        return $next($request);
    }
}
