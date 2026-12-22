<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cierra la sesión si el administrador desactivó la cuenta mientras el usuario estaba conectado.
 */
class CuentaActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario && !$usuario->activo) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['error' => 'Tu cuenta está desactivada.'], 403);
            }
            return redirect()->route('login')->with('error', 'Tu cuenta está desactivada. Comunícate con el administrador.');
        }

        return $next($request);
    }
}
