<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Autentikasi admin diperlukan.'], 401);
            }
            return redirect()->route('admin.login');
        }

        if (! $user->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak. Hanya administrator aktif yang diizinkan.'], 403);
            }
            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
