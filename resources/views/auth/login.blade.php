@extends('layouts.app')
@section('titulo', 'Ingresar')

@section('contenido')
<main class="ingreso">
  <div class="ingreso-arte">
    <!-- Ilustración: separata con un pasaje resaltado y una pregunta -->
    <svg viewBox="0 0 320 220" width="320" aria-hidden="true">
      <rect x="40" y="26" width="170" height="186" rx="6" fill="#E5EDF5"/>
      <rect x="56" y="12" width="170" height="186" rx="6" fill="#fff" stroke="#16324F" stroke-width="2.5"/>
      <path d="M78 44h126M78 62h126M78 80h96" stroke="#C8D5E2" stroke-width="5" stroke-linecap="round"/>
      <path d="M78 110h126" stroke="#FFD84D" stroke-width="14" stroke-linecap="round"/>
      <path d="M78 110h126" stroke="#16324F" stroke-opacity=".35" stroke-width="4" stroke-linecap="round"/>
      <path d="M78 140h126M78 158h80" stroke="#C8D5E2" stroke-width="5" stroke-linecap="round"/>
      <path d="M214 110h30" stroke="#1F7A6C" stroke-width="2.5" stroke-dasharray="4 5"/>
      <rect x="244" y="82" width="64" height="56" rx="12" fill="#1F7A6C"/>
      <path d="M266 99a10 10 0 1 1 14 9.2c-2.6 1.2-4 3-4 6M276 125h0" stroke="#fff" stroke-width="4" stroke-linecap="round" fill="none"/>
    </svg>
    <h1>Ingresa y sigue estudiando con tu material.</h1>
    <p>Usa tu correo institucional. Si no tienes cuenta, solicítala al administrador de la plataforma.</p>
  </div>

  <section class="card">
    <h2>Ingresar</h2>
    <p class="intro">Accede a tus cursos, al asistente y a tus evaluaciones.</p>

    @include('partials.mensajes')

    <form action="{{ route('login.ingresar') }}" method="POST" class="form" id="loginForm">
      @csrf
      <div class="form-group">
        <label for="correo">Correo institucional</label>
        <input class="input-control" type="email" id="correo" name="correo" required autocomplete="username" placeholder="nombre@uns.edu.pe" value="{{ old('correo') }}">
      </div>

      <div class="form-group">
        <label for="clave">Contraseña</label>
        <input class="input-control" type="password" id="clave" name="clave" required minlength="6" autocomplete="current-password" placeholder="••••••••">
        <label class="check"><input type="checkbox" id="verClave"> Mostrar contraseña</label>
      </div>

      <button type="submit" class="btn-submit">Ingresar</button>
    </form>
  </section>
</main>
@endsection
