<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * Autentikasi untuk route API:
 *  - Browser: sesi login dari halaman /login (perubahan data wajib AJAX).
 *  - curl/script: HTTP Basic Auth (email:password), tanpa session.
 */
class SessionOrBasicAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->check()) {
            // Perlindungan CSRF sederhana: ubah data via sesi hanya dari AJAX same-origin.
            if (! $request->isMethodSafe() && ! $request->ajax()) {
                return response()->json(['message' => 'Permintaan tidak valid.'], 419);
            }

            return $next($request);
        }

        if ($request->getUser() !== null) {
            try {
                Auth::onceBasic('email');

                return $next($request);
            } catch (UnauthorizedHttpException) {
                // jatuh ke respons 401 di bawah
            }
        }

        // Tanpa header WWW-Authenticate agar browser tidak memunculkan popup bawaan.
        return response()->json(['message' => 'Unauthenticated.'], 401);
    }
}
