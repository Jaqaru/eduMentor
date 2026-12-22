@extends('layouts.app')
@section('titulo', 'Editar curso')

@section('contenido')
<main class="container estrecho">
  <section class="card">
    <h2>Editar Curso</h2>
    <p class="intro">Modifica los datos de la asignatura. Los materiales, preguntas y estudiantes asignados se mantienen.</p>


    <form action="{{ route('cursos.update', $curso) }}" method="POST" class="form">
      @csrf
      @method('PUT')

      <div class="form-group">
        <label for="curso">Nombre del curso</label>
        <input class="input-control" type="text" id="curso" name="curso" required maxlength="120" value="{{ old('curso', $curso->nombre) }}">
      </div>

      <div class="form-group">
        <label for="codigo">Código del curso (5 o 6 dígitos numéricos)</label>
        <input class="input-control" type="text" id="codigo" name="codigo" required pattern="[0-9]{5,6}" value="{{ old('codigo', $curso->codigo) }}">
      </div>

      <div class="form-group">
        <label for="ciclo">Ciclo académico</label>
        <select class="input-control" id="ciclo" name="ciclo" required>
          @for ($i = 1; $i <= 10; $i++)
            <option value="{{ $i }}" @selected((int) old('ciclo', $curso->ciclo) === $i)>Ciclo {{ $i }}</option>
          @endfor
        </select>
      </div>

      <div class="form-group">
        <label for="descripcion">Descripción y sumilla del curso</label>
        <textarea class="input-control" id="descripcion" name="descripcion" rows="4" maxlength="300" required>{{ old('descripcion', $curso->descripcion) }}</textarea>
      </div>

      <button type="submit" class="btn-submit">Guardar cambios</button>
    </form>

    <p style="margin-top: 15px;"><a href="{{ route('cursos.index') }}">&laquo; Volver al listado de cursos</a></p>
  </section>
</main>
@endsection
