<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        // Cek apakah sudah login
        if (!$request->user()) {
            return redirect()->route('login');
        }

        // Cek apakah role user sesuai
        if (!in_array($request->user()->role, $roles)) {
            abort(403, 'Akses ditolak. Role Anda tidak memiliki izin.');
        }

        return $next($request);
    }
}