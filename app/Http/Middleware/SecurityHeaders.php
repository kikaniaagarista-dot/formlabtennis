<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan standar untuk setiap halaman.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Halaman FORMLAB tidak boleh ditampilkan di dalam iframe website lain (anti clickjacking).
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Browser tidak boleh menebak jenis file (mencegah file upload dijalankan sebagai script).
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Alamat lengkap halaman tidak dikirim ke website lain saat member mengklik link keluar.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Fitur browser yang tidak dipakai FORMLAB dimatikan.
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), interest-cohort=()');

        // Website online: browser wajib selalu memakai HTTPS selama 1 tahun.
        if (app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}