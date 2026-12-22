<?php

namespace App\Http\Controllers;

use App\Services\AccesoCursos;
use App\Services\EstadisticasService;
use Illuminate\Http\Request;

class EstadisticaController extends Controller
{
    public function index(Request $request, AccesoCursos $acceso, EstadisticasService $estadisticas)
    {
        $stats = $estadisticas->obtener($acceso->ids($acceso->cursosDe($request->user())));

        return view('estadisticas.index', ['stats' => $stats, 'base' => $stats['total_valoradas']]);
    }
}
