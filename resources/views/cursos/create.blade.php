@extends('layouts.app')
@section('titulo', 'Registrar curso')

@section('contenido')
<main class="container estrecho">
  <section class="card" id="registro">
    <h2>Registro de Curso Académico</h2>
    <p class="intro">Módulo exclusivo para docentes. Registra una nueva asignatura para luego cargar sus contenidos y separatas autorizadas.</p>

    @if (session('cursoCreado'))
      <div class="resultado">
        <p><strong>Estado:</strong> <span class="ok">{{ session('cursoCreado') }}</span></p>
        <div style="margin-top: 15px;">
          <a class="btn btn-sm" href="{{ route('cursos.index') }}">Ir al listado de cursos</a>
          <a class="btn btn-sec btn-sm" href="{{ route('materiales.index') }}">Cargar material a este curso</a>
        </div>
      </div>
    @endif


    <form action="{{ route('cursos.store') }}" method="POST" class="form">
@csrf
      <div class="form-group">
        <label for="docente">Docente responsable</label>
        <input class="input-control" type="text" id="docente" readonly value="{{ auth()->user()->nombre }} ({{ auth()->user()->correo }})" style="background: #eef2f6;">
      </div>

      <div class="form-group">
        <label for="curso">Nombre del curso</label>
        <input class="input-control" type="text" id="curso" name="curso" required placeholder="Ej. Redes y Comunicaciones II" value="{{ old('curso') }}">
      </div>

      <div class="form-group">
        <label for="codigo">Código del curso (5 o 6 dígitos numéricos)</label>
        <input class="input-control" type="text" id="codigo" name="codigo" required pattern="[0-9]{5,6}" placeholder="Ej. 101237" value="{{ old('codigo') }}">
      </div>

      <div class="form-group">
        <label for="ciclo">Ciclo académico</label>
        <select class="input-control" id="ciclo" name="ciclo" required>
          <option value="">-- Seleccione el ciclo --</option>
          @for ($i = 1; $i <= 10; $i++)
            <option value="{{ $i }}" @selected(old('ciclo') == $i)>
              Ciclo {{ $i }}
            </option>
          @endfor
        </select>
      </div>

      <div class="form-group">
        <label for="descripcion">Descripción y sumilla del curso</label>
        <textarea class="input-control" id="descripcion" name="descripcion" rows="4" maxlength="300" required placeholder="Describe brevemente los objetivos y contenidos del curso...">{{ old('descripcion') }}</textarea>
        <small id="contador">0 / 300</small>
      </div>

      <button type="submit" class="btn-submit">Guardar y dar de alta curso</button>
    </form>
    
    <p style="margin-top: 15px;"><a href="{{ route('cursos.index') }}">&laquo; Volver al listado de cursos</a></p>
  </section>
</main>
@endsection
