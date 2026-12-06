<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->aktif) {
            abort(403, 'Akun tidak aktif atau tidak memiliki akses.');
        }

        $allowed = in_array($user->role, $roles, true)
            || ($user->role === 'admin' && in_array('tu', $roles, true));

        if (! $allowed) {
            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
