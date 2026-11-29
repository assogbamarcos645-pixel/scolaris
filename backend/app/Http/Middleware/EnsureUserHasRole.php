<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Vérifie que l'utilisateur connecté possède l'un des rôles autorisés.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Non authentifié.',
            ], 401);
        }

        $allowedRoles = array_values(array_filter(array_map(
            static fn (string $role): ?Role => Role::tryFrom(trim($role)),
            $roles
        )));

        if ($allowedRoles === [] || ! $user->hasRole(...$allowedRoles)) {
            return response()->json([
                'message' => 'Accès refusé. Vous n\'avez pas les permissions nécessaires pour effectuer cette action.',
            ], 403);
        }

        return $next($request);
    }
}
