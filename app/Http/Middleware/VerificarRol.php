<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe una ruta a uno o más roles. Uso: ->middleware('rol:docente,estudiante')
 */
class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if (!$usuario || !in_array($usuario->rol, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'No tienes permiso para realizar esta acción.'], 403);
            }
            return redirect()->route('panel', ['error' => 'acceso_denegado']);
        }

        return $next($request);
    }
}
