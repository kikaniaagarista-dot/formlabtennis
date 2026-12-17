<?php

namespace App\Http\Middleware;

use App\Support\AdminAccess;
use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect('/login');
        }

        if (auth()->user()->role !== 'admin') {
            abort(403, 'You do not have admin access.');
        }

        // Role admin, tapi emailnya tidak ada di daftar ADMIN_EMAILS → keluarkan.
        if (! AdminAccess::allowed(auth()->user())) {
            Log::warning('Akses admin ditolak (email tidak terdaftar)', [
                'email' => auth()->user()->email,
                'ip'    => $request->ip(),
            ]);

            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort(403, 'You do not have admin access.');
        }

        return $next($request);
    }
}