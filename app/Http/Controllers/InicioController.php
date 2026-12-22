<?php

namespace App\Http\Controllers;

class InicioController extends Controller
{
    // Página pública (landing page)
    public function index()
    {
        return view('inicio');
    }
}
