@extends('layouts.app')
@section('titulo', 'Estudiantes por curso')

@section('contenido')
<main class="container">
  <div class="acciones-top">
    <div>
      <h2>Estudiantes por Curso</h2>
      <p class="intro">Solo los estudiantes asignados pueden ver el material, consultar al asistente y resolver las evaluaciones del curso.</p>
    </div>
    @if ($cursos->isNotEmpty())
      <div>
        <form method="GET" action="{{ route('estudiantes.index') }}" style="display: flex; gap: 8px; align-items: center;">
          <label for="curso_id" style="font-weight: 600;">Curso:</label>
          <select name="curso_id" id="curso_id" class="input-control" style="width: auto;" onchange="this.form.submit()">
            @foreach ($cursos as $c)
              <option value="{{ (int)$c['id'] }}" @selected($cursoId === (int) $c['id'])>
                {{ $c['nombre'] }}
              </option>
            @endforeach
          </select>
        </form>
      </div>
    @endif
  </div>


  @if (!$cursoActual)
    <p class="alerta">Primero registra un curso en <a href="{{ route('cursos.create') }}">Registrar curso</a>.</p>
  @else
    <section class="card" style="margin-bottom: 25px;">
      <h3>+ Asignar estudiante a {{ $cursoActual['nombre'] }}</h3>
      <form action="{{ route('estudiantes.store') }}" method="POST" class="form" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;">
@csrf
        <input type="hidden" name="curso_id" value="{{ $cursoId }}">
        <div class="form-group" style="flex: 1 1 300px; margin-bottom: 0;">
          <label for="correo">Correo institucional del estudiante</label>
          <input class="input-control" type="email" id="correo" name="correo" required placeholder="estudiante@uns.edu.pe" value="{{ old('correo') }}">
          <small class="ayuda">El estudiante debe tener una cuenta creada por el administrador.</small>
        </div>
        <button type="submit" class="btn">Asignar</button>
      </form>
    </section>

    <h3>Estudiantes asignados ({{ count($estudiantes) }})</h3>
    @if (empty($estudiantes))
      <p class="alerta">Este curso todavía no tiene estudiantes asignados.</p>
    @else
      <div class="tabla-responsive">
        <table class="tabla">
          <thead>
            <tr>
              <th>Estudiante</th>
              <th>Correo</th>
              <th>Asignado</th>
              <th>Intentos</th>
              <th>Última nota</th>
              <th>Mejor nota</th>
              <th>Acción</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($estudiantes as $e)
              <tr>
                <td>{{ $e['nombre'] }}</td>
                <td>{{ $e['correo'] }}</td>
                <td>{{ $e['asignado_en'] }}</td>
                <td>{{ (int)$e['intentos'] }}</td>
                <td>{{ $e['ultima_nota'] !== null ? $e['ultima_nota'] : '—' }}</td>
                <td>{{ $e['mejor_nota'] !== null ? $e['mejor_nota'] : '—' }}</td>
                <td>
                  <form method="POST" action="{{ route('estudiantes.destroy', [$cursoId, $e['id']]) }}" style="display:inline"
                        data-confirmar="¿Retirar a {{ $e['nombre'] }} de {{ $cursoActual['nombre'] }}? Ya no podrá consultar el asistente ni ver el material de este curso."
                        data-confirmar-titulo="Retirar estudiante" data-confirmar-boton="Retirar">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-peligro">Retirar</button>
                  </form>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  @endif

  <p style="margin-top: 25px;"><a href="{{ route('panel') }}">&laquo; Volver a mi panel</a></p>
</main>
@endsection
