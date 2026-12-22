<?php

use App\Http\Controllers\AsistenteController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\EstadisticaController;
use App\Http\Controllers\EstudianteCursoController;
use App\Http\Controllers\EvaluacionController;
use App\Http\Controllers\HistorialController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| EduMentor - Rutas web
|--------------------------------------------------------------------------
| Público: landing page e inicio de sesión.
| Con sesión: cada grupo de rutas se limita por rol con el middleware "rol".
*/

Route::get('/', [InicioController::class, 'index'])->name('inicio');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'formulario'])->name('login');
    Route::post('/login', [AuthController::class, 'ingresar'])->middleware('throttle:10,1')->name('login.ingresar');
});

Route::middleware(['auth', 'cuenta.activa'])->group(function () {
    Route::post('/logout', [AuthController::class, 'salir'])->name('logout');
    Route::get('/panel', [PanelController::class, 'index'])->name('panel');

    // ---------- Docente y estudiante ----------
    Route::middleware('rol:docente,estudiante')->group(function () {
        Route::get('/cursos', [CursoController::class, 'index'])->name('cursos.index');
        Route::get('/materiales', [MaterialController::class, 'index'])->name('materiales.index');
        Route::get('/materiales/{material}/fragmentos', [MaterialController::class, 'fragmentos'])->name('materiales.fragmentos');
        Route::get('/materiales/{material}/archivo', [MaterialController::class, 'archivo'])->name('materiales.archivo');
        Route::get('/historial', [HistorialController::class, 'index'])->name('historial.index');
        Route::get('/evaluaciones', [EvaluacionController::class, 'index'])->name('evaluaciones.index');
    });

    // ---------- Solo docente ----------
    Route::middleware('rol:docente')->group(function () {
        Route::get('/cursos/crear', [CursoController::class, 'create'])->name('cursos.create');
        Route::post('/cursos', [CursoController::class, 'store'])->name('cursos.store');
        Route::get('/cursos/{curso}/editar', [CursoController::class, 'edit'])->name('cursos.edit');
        Route::put('/cursos/{curso}', [CursoController::class, 'update'])->name('cursos.update');
        Route::delete('/cursos/{curso}', [CursoController::class, 'destroy'])->name('cursos.destroy');

        Route::get('/estudiantes', [EstudianteCursoController::class, 'index'])->name('estudiantes.index');
        Route::post('/estudiantes', [EstudianteCursoController::class, 'store'])->name('estudiantes.store');
        Route::delete('/estudiantes/{curso}/{estudiante}', [EstudianteCursoController::class, 'destroy'])->name('estudiantes.destroy');

        Route::post('/materiales', [MaterialController::class, 'store'])->name('materiales.store');
        Route::put('/materiales/{material}', [MaterialController::class, 'update'])->name('materiales.update');
        Route::delete('/materiales/{material}', [MaterialController::class, 'destroy'])->name('materiales.destroy');
        Route::post('/materiales/{material}/procesar', [MaterialController::class, 'procesar'])->name('materiales.procesar');
        Route::delete('/materiales/{material}/definitivo', [MaterialController::class, 'eliminar'])
            ->withTrashed()->name('materiales.eliminar');
        Route::post('/materiales/{material}/restaurar', [MaterialController::class, 'restaurar'])
            ->withTrashed()->name('materiales.restaurar');

        Route::post('/evaluaciones/preguntas', [EvaluacionController::class, 'storePregunta'])->name('preguntas.store');
        Route::put('/evaluaciones/preguntas/{pregunta}', [EvaluacionController::class, 'updatePregunta'])->name('preguntas.update');
        Route::delete('/evaluaciones/preguntas/{pregunta}', [EvaluacionController::class, 'destroyPregunta'])->name('preguntas.destroy');

        Route::get('/estadisticas', [EstadisticaController::class, 'index'])->name('estadisticas.index');
    });

    // ---------- Solo estudiante ----------
    Route::middleware('rol:estudiante')->group(function () {
        Route::get('/asistente', [AsistenteController::class, 'index'])->name('asistente.index');
        Route::post('/asistente/preguntar', [AsistenteController::class, 'preguntar'])->name('asistente.preguntar');
        Route::post('/asistente/valorar', [AsistenteController::class, 'valorar'])->name('asistente.valorar');
        Route::post('/evaluaciones/calificar', [EvaluacionController::class, 'calificar'])->name('evaluaciones.calificar');
    });

    // ---------- Solo administrador ----------
    Route::middleware('rol:admin')->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::put('/usuarios/{usuario}/clave', [UsuarioController::class, 'clave'])->name('usuarios.clave');
        Route::patch('/usuarios/{usuario}/estado', [UsuarioController::class, 'estado'])->name('usuarios.estado');
    });
});
