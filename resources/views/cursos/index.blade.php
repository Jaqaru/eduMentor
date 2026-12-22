@extends('layouts.app')
@section('titulo', 'Cursos')

@section('contenido')
<main class="container">
  <div class="acciones-top">
    <div>
      <h2>Asignaturas Académicas</h2>
      <p class="intro">{{ auth()->user()->esDocente() ? 'Cursos que dictas en la plataforma.' : 'Cursos a los que tu docente te asignó.' }}</p>
    </div>
    @if (auth()->user()->esDocente())
      <div>
        <a href="{{ route('cursos.create') }}" class="btn">+ Registrar nuevo curso</a>
      </div>
    @endif
  </div>


  <div class="grid">
    @if ($cursos->isEmpty())
      <p class="alerta">{{ auth()->user()->esDocente() ? 'Aún no registras cursos.' : 'Todavía no estás asignado a ningún curso. Solicita a tu docente que te agregue.' }}</p>
    @endif
    @foreach ($cursos as $c)
      @php
        $numMateriales = (int) $c['num_materiales'];
        $numPreguntas = (int) $c['num_preguntas'];
      @endphp
      <article class="card">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
          <span class="badge badge-azul">Código: {{ $c['codigo'] }}</span>
          <span class="badge badge-verde">Ciclo {{ $c['ciclo'] }}</span>
        </div>
        
        <h3 style="margin-top: 10px;">{{ $c['nombre'] }}</h3>
        <p style="font-size: 0.92rem; color: #555; margin: 8px 0;">{{ $c['descripcion'] }}</p>
        
        <div style="background: #f8fafc; border-radius: 6px; padding: 10px; margin: 12px 0; font-size: 0.88rem;">
          <p><strong>Documentos en base de conocimiento:</strong> {{ $numMateriales }}</p>
          <p><strong>Preguntas de autoevaluación:</strong> {{ $numPreguntas }}</p>
        </div>

        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
          @if (auth()->user()->esDocente())
            <a href="{{ route('materiales.index', ['curso_id' => $c['id']]) }}" class="btn btn-sm">Gestionar material</a>
            <a href="{{ route('estudiantes.index', ['curso_id' => $c['id']]) }}" class="btn btn-sec btn-sm">Estudiantes</a>
            <a href="{{ route('evaluaciones.index', ['curso_id' => $c['id']]) }}" class="btn btn-sec btn-sm">Banco de preguntas</a>
            <a href="{{ route('cursos.edit', $c['id']) }}" class="btn btn-sec btn-sm">Editar</a>
            <form method="POST" action="{{ route('cursos.destroy', $c['id']) }}" style="display:inline"
                  data-confirmar="¿Eliminar el curso «{{ $c['nombre'] }}»? Si ya tiene consultas de estudiantes, se archivará para conservar su historial; si no, se eliminará junto con su material."
                  data-confirmar-titulo="Eliminar curso" data-confirmar-boton="Eliminar">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-sm btn-peligro">Eliminar</button>
            </form>
          @else
            <a href="{{ route('asistente.index', ['curso_id' => $c['id']]) }}" class="btn btn-sm">Consultar asistente</a>
            <a href="{{ route('materiales.index', ['curso_id' => $c['id']]) }}" class="btn btn-sec btn-sm">Ver material</a>
            <a href="{{ route('evaluaciones.index', ['curso_id' => $c['id']]) }}" class="btn btn-sec btn-sm">Autoevaluación</a>
          @endif
        </div>
      </article>
    @endforeach
  </div>

  <p style="margin-top: 20px;"><a href="{{ route('panel') }}">&laquo; Volver a mi panel</a></p>
</main>
@endsection
