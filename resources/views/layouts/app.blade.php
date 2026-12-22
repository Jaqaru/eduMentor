@php
  $usuarioActual = auth()->user();
  $activo = fn (...$rutas) => request()->routeIs(...$rutas) ? 'activo' : '';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('titulo', 'Inicio') | EduMentor</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('img/favicon.svg') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500&display=swap">
  <link rel="stylesheet" href="{{ asset('css/styles.css') }}?v=6.0">
  @auth
  <script>try{if(localStorage.getItem('em-sidebar')==='mini')document.documentElement.classList.add('sidebar-mini')}catch(e){}</script>
  @endauth
</head>
<body class="{{ $usuarioActual ? 'con-sesion' : 'publico' }}">
@include('partials.sprite')

@guest
<!-- ================= Visitantes / público en general ================= -->
<header class="header">
  <a class="logo" href="{{ route('inicio') }}" aria-label="EduMentor, ir al inicio">
    <img src="{{ asset('img/logo.svg') }}" alt="" width="36" height="36"><span class="logo-txt"><span>edu</span><b>Mentor</b></span>
  </a>
  <button class="menu-btn" id="menuBtn" aria-label="Abrir menú"><x-icono n="menu"/></button>
  <nav class="nav" id="menu">
    <a href="{{ route('inicio') }}" class="{{ $activo('inicio') }}">Inicio</a>
    <a href="{{ route('inicio') }}#como-funciona">Cómo funciona</a>
    <a href="{{ route('inicio') }}#nosotros">Quiénes somos</a>
    <a href="{{ route('inicio') }}#ubicacion">Ubicación</a>
    <a href="{{ route('login') }}" class="btn-nav {{ $activo('login') }}">Ingresar</a>
  </nav>
</header>

@yield('contenido')

<footer class="footer">
  <div class="footer-inner">
    <a class="logo" href="{{ route('inicio') }}" aria-label="EduMentor, ir al inicio">
      <img src="{{ asset('img/logo.svg') }}" alt="" width="30" height="30"><span class="logo-txt"><span>edu</span><b>Mentor</b></span>
    </a>
    <p>&copy; 2026 Grupo 03, Aplicaciones Distribuidas I. Escuela Profesional de Ingeniería de Sistemas e Informática, Universidad Nacional del Santa.</p>
    <nav class="footer-links" aria-label="Enlaces del pie">
      <a href="{{ route('inicio') }}#como-funciona">Cómo funciona</a>
      <a href="{{ route('inicio') }}#nosotros">Quiénes somos</a>
      <a href="{{ route('login') }}">Ingresar</a>
    </nav>
  </div>
</footer>
@endguest

@auth
<!-- ================= Usuarios con sesión: aplicación ================= -->
<div class="app">
  <aside class="sidebar" id="menu" aria-label="Navegación principal">
    <div class="side-cab">
      <a class="logo" href="{{ route('inicio') }}" aria-label="EduMentor, ir al inicio">
        <img src="{{ asset('img/logo.svg') }}" alt="" width="34" height="34"><span class="logo-txt"><span>edu</span><b>Mentor</b></span>
      </a>
      <button class="side-colapsar" id="colapsarMenu" type="button" aria-label="Contraer menú lateral" title="Contraer menú"><x-icono n="colapsar"/></button>
    </div>

    <nav class="side-nav">
      <span class="side-grupo">General</span>
      <a href="{{ route('inicio') }}" class="{{ $activo('inicio') }}" title="Inicio"><x-icono n="inicio"/><span>Inicio</span></a>
      <a href="{{ route('panel') }}" class="{{ $activo('panel') }}" title="Mi panel"><x-icono n="panel"/><span>Mi panel</span></a>

      @if ($usuarioActual->esDocente())
        <span class="side-grupo">Docencia</span>
        <a href="{{ route('cursos.index') }}" class="{{ $activo('cursos.*') }}" title="Mis cursos"><x-icono n="libro"/><span>Mis cursos</span></a>
        <a href="{{ route('materiales.index') }}" class="{{ $activo('materiales.*') }}" title="Material académico"><x-icono n="archivo"/><span>Material académico</span></a>
        <a href="{{ route('estudiantes.index') }}" class="{{ $activo('estudiantes.*') }}" title="Estudiantes"><x-icono n="usuarios"/><span>Estudiantes</span></a>
        <a href="{{ route('evaluaciones.index') }}" class="{{ $activo('evaluaciones.*') }}" title="Banco de preguntas"><x-icono n="lista"/><span>Banco preguntas</span></a>
        <span class="side-grupo">Seguimiento</span>
        <a href="{{ route('historial.index') }}" class="{{ $activo('historial.*') }}" title="Consultas"><x-icono n="mensaje"/><span>Consultas</span></a>
        <a href="{{ route('estadisticas.index') }}" class="{{ $activo('estadisticas.*') }}" title="Estadísticas"><x-icono n="grafico"/><span>Estadísticas</span></a>
      @elseif ($usuarioActual->esEstudiante())
        <span class="side-grupo">Estudio</span>
        <a href="{{ route('asistente.index') }}" class="{{ $activo('asistente.*') }}" title="Asistente RAG"><x-icono n="chispa"/><span>Asistente RAG</span></a>
        <a href="{{ route('materiales.index') }}" class="{{ $activo('materiales.*') }}" title="Materiales"><x-icono n="archivo"/><span>Materiales</span></a>
        <a href="{{ route('evaluaciones.index') }}" class="{{ $activo('evaluaciones.*') }}" title="Evaluaciones"><x-icono n="check"/><span>Evaluaciones</span></a>
        <a href="{{ route('historial.index') }}" class="{{ $activo('historial.*') }}" title="Mi historial"><x-icono n="historial"/><span>Mi historial</span></a>
      @elseif ($usuarioActual->esAdmin())
        <span class="side-grupo">Administración</span>
        <a href="{{ route('usuarios.index') }}" class="{{ $activo('usuarios.*') }}" title="Usuarios"><x-icono n="usuarios"/><span>Usuarios</span></a>
      @endif
    </nav>

    <div class="side-pie">
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn-nav" title="Cerrar sesión"><x-icono n="salir"/><span>Salir ({{ $usuarioActual->nombreRol() }})</span></button>
      </form>
    </div>
  </aside>
  <div class="side-velo" id="veloMenu" hidden></div>

  <div class="app-main">
    <header class="topbar">
      <button class="menu-btn" id="menuBtn" type="button" aria-label="Abrir menú"><x-icono n="menu"/></button>
      <div class="topbar-titulo">
        <span class="miga">{{ $usuarioActual->nombreRol() }}</span>
        <strong>@yield('titulo', 'EduMentor')</strong>
      </div>
      <div class="usuario-chip">
        <span class="avatar avatar-{{ $usuarioActual->rol }}" aria-hidden="true">{{ \App\Support\Texto::iniciales($usuarioActual->nombre) }}</span>
        <span class="usuario-datos">
          <strong>{{ $usuarioActual->nombre }}</strong>
          <small>{{ $usuarioActual->nombreRol() }} · Semestre 2026-I</small>
        </span>
      </div>
    </header>

    @include('partials.avisos')

    @yield('contenido')

    <footer class="footer footer-app">
      <span>&copy; 2026 EduMentor · Grupo 03, Aplicaciones Distribuidas I · Universidad Nacional del Santa</span>
      <a href="{{ route('inicio') }}">Ir a la página de inicio</a>
    </footer>
  </div>
</div>
@endauth

<script src="{{ asset('js/main.js') }}?v=6.0"></script>
@stack('scripts')
</body>
</html>
