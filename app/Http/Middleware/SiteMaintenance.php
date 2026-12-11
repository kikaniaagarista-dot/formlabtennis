<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Saklar "Seluruh website" di Admin → Maintenance.
 * Saat aktif, pengunjung & member melihat halaman maintenance,
 * sedangkan admin tetap bisa login dan memakai website seperti biasa.
 */
class SiteMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! SiteSetting::paused('site')) {
            return $next($request);
        }

        // Admin selalu boleh lewat.
        if ($request->user()?->role === 'admin') {
            return $next($request);
        }

        // Halaman yang tetap dibuka: login (supaya admin bisa masuk) dan webhook Midtrans.
        if ($request->is('login', 'logout', 'auth/google', 'auth/google/*', 'midtrans/*')) {
            return $next($request);
        }

        return response()->view('errors.maintenance', [
            'message' => SiteSetting::pausedMessage('site'),
        ], 503);
    }
}
