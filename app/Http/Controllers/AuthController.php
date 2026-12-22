<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Inicio y cierre de sesión contra la tabla usuarios (contraseñas con bcrypt).
 */
class AuthController extends Controller
{
    public function formulario()
    {
        return view('auth.login');
    }

    public function ingresar(Request $request)
    {
        $datos = $request->validate([
            'correo' => ['required', 'email'],
            'clave'  => ['required', 'string'],
        ], [
            'required' => 'Por favor ingresa tu correo y contraseña.',
            'email'    => 'Ingresa un correo válido.',
        ]);

        // Solo cuentas activas. Laravel compara la clave con el hash bcrypt de la columna "clave".
        $credenciales = [
            'correo'   => strtolower(trim($datos['correo'])),
            'password' => $datos['clave'],
            'activo'   => 1,
        ];

        if (Auth::attempt($credenciales)) {
            $request->session()->regenerate();   // evita la fijación de sesión
            return redirect()->intended(route('panel'));
        }

        return back()
            ->withInput($request->only('correo'))
            ->with('error', 'Correo o contraseña incorrectos. Revisa los datos e inténtalo de nuevo.');
    }

    public function salir(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('inicio');
    }
}
