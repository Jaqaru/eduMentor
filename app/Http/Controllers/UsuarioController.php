<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsuarioRequest;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Gestión de cuentas (solo administrador). Las cuentas no se borran:
 * se desactivan para conservar cursos, consultas y notas.
 */
class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $filtroRol = (string) $request->query('rol', '');

        $usuarios = Usuario::query()
            ->when(array_key_exists($filtroRol, Usuario::ROLES), fn ($q) => $q->where('rol', $filtroRol))
            ->withCount([
                'cursosDictados as cursos_dictados',
                'cursosAsignados as cursos_asignados',
            ])
            ->orderBy('rol')->orderBy('nombre')
            ->get();

        return view('usuarios.index', [
            'usuarios'  => $usuarios,
            'filtroRol' => $filtroRol,
            'editar'    => $request->filled('editar') ? Usuario::find((int) $request->query('editar')) : null,
        ]);
    }

    public function store(UsuarioRequest $request)
    {
        Usuario::create([
            'nombre' => trim($request->nombre),
            'correo' => $request->correo,
            'clave'  => Hash::make($request->clave),
            'rol'    => $request->rol,
        ]);

        return back()->with('exito', "Cuenta de {$request->nombre} creada correctamente.");
    }

    // El rol no se modifica: un docente con cursos o un estudiante con consultas quedaría incoherente
    public function update(UsuarioRequest $request, Usuario $usuario)
    {
        $usuario->update(['nombre' => trim($request->nombre), 'correo' => $request->correo]);

        return back()->with('exito', 'Datos del usuario actualizados.');
    }

    public function clave(Request $request, Usuario $usuario)
    {
        $request->validate(['clave' => ['required', 'string', 'min:6']], [
            'required' => 'Escribe la nueva contraseña.',
            'min'      => 'La nueva contraseña debe tener al menos 6 caracteres.',
        ]);
        $usuario->update(['clave' => Hash::make($request->clave)]);

        return back()->with('exito', 'Contraseña restablecida.');
    }

    public function estado(Request $request, Usuario $usuario)
    {
        if ((int) $usuario->id === (int) $request->user()->id) {
            return back()->with('error', 'No puedes desactivar tu propia cuenta.');
        }
        $usuario->update(['activo' => !$usuario->activo]);

        return back()->with('exito', $usuario->activo ? 'Cuenta activada.' : 'Cuenta desactivada: ya no podrá iniciar sesión.');
    }
}
