@extends('layouts.app')
@section('titulo', auth()->user()->esDocente() ? 'Consultas de estudiantes' : 'Mi historial de consultas')

@section('contenido')
<main class="container">
  <div class="acciones-top">
    <div>
      <h2>{{ auth()->user()->esDocente() ? 'Supervisión de Consultas de Estudiantes' : 'Mi Historial de Consultas Académicas' }}</h2>
      <p class="intro">
        {{ auth()->user()->esDocente() 
          ? 'Revisa las preguntas que tus estudiantes están formulando al asistente RAG, las fuentes citadas y la satisfacción registrada.' 
          : 'Consulta tus preguntas anteriores y revisa las explicaciones fundamentadas sin necesidad de volver a consultar.' }}
      </p>
    </div>
    <div>
      <form method="GET" action="{{ route('historial.index') }}" style="display: flex; gap: 8px; align-items: center;">
        <label for="filtroCurso" style="font-weight: 600; font-size: 0.9rem;">Curso:</label>
        <select name="curso_id" id="filtroCurso" class="input-control" style="width: auto;" onchange="this.form.submit()">
          <option value="0">Todos los cursos</option>
          @foreach ($cursos as $c)
            <option value="{{ $c['id'] }}" @selected($cursoFiltroId === (int) $c['id'])>
              {{ $c['nombre'] }}
            </option>
          @endforeach
        </select>
      </form>
    </div>
  </div>

  @if (empty($consultas))
    <div class="card">
      <p class="alerta">No hay consultas registradas en este momento.</p>
      @if (auth()->user()->esEstudiante())
        <p><a href="{{ route('asistente.index') }}" class="btn">Realizar una consulta al asistente</a></p>
      @endif
    </div>
  @else
    <div style="display: flex; flex-direction: column; gap: 18px;">
      @foreach ($consultas as $item)
        @php $nombreCurso = $item['curso_nombre']; @endphp
        <article class="card" style="border-left: 5px solid var(--azul);">
          <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 10px;">
            <div>
              <span class="badge badge-azul">{{ $nombreCurso }}</span>
              @if (auth()->user()->esDocente())
                <span class="badge badge-verde">Estudiante: {{ $item['estudiante_nombre'] }}</span>
              @endif
            </div>
            <span style="font-size: 0.85rem; color: #666;">{{ $item['creado_en'] }}</span>
          </div>

          <h3 style="color: var(--azul-osc); font-size: 1.1rem; margin-bottom: 8px;">
            Q: {{ $item['pregunta'] }}
          </h3>

          <div style="background: #fafcff; border: 1px solid #e1eaf2; border-radius: 6px; padding: 12px; margin-bottom: 10px;">
            <p style="margin-bottom: 8px;"><strong>Respuesta del asistente:</strong>
              @if ((int)$item['abstencion'] === 1)<span class="badge badge-amarillo">Sin información en el material</span>@endif
            </p>
            <p>{!! nl2br(e($item['respuesta'])) !!}</p>
          </div>

          <!-- Fuentes citadas -->
          @if (!empty($item['fuentes']))
            <div style="margin-top: 10px;">
              <strong style="font-size: 0.88rem; color: var(--verde-osc);">Fuentes citadas:</strong>
              @foreach ($item['fuentes'] as $f)
                <div class="fuente-box">
                  <strong>[{{ $loop->iteration }}] {{ $f['documento'] }}</strong> &middot; 
                  <span>{{ $f['unidad'] }} (Fragmento {{ $f['pagina'] }})</span>
                  <span class="fuente-texto">"{{ $f['texto'] }}"</span>
                </div>
              @endforeach
            </div>
          @endif

          <!-- Estado de valoración -->
          <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid #f0f2f5; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; font-size: 0.88rem;">
            <div>
              <span>Calificación del estudiante: </span>
              @if ($item['utilidad'] === 'util')
                <span class="badge badge-verde">👍 Útil</span>
              @elseif ($item['utilidad'] === 'parcial')
                <span class="badge badge-amarillo">😐 Parcialmente útil</span>
              @elseif ($item['utilidad'] === 'no_util')
                <span class="badge badge-rojo">👎 No útil</span>
              @else
                <span class="badge" style="background: #e2e8f0;">Sin calificar</span>
              @endif

              @if (!empty($item['reporte']))
                <span class="badge badge-rojo" style="margin-left: 6px;">Reporte: {{ str_replace('_', ' ', $item['reporte']) }}</span>
              @endif
            </div>

            @if (auth()->user()->esEstudiante())
              <a href="{{ route('asistente.index', ['curso_id' => $item['curso_id']]) }}" class="btn btn-sec btn-sm">Preguntar de nuevo</a>
            @endif
          </div>
        </article>
      @endforeach
    </div>
  @endif

  <p style="margin-top: 25px;"><a href="{{ route('panel') }}">&laquo; Volver a mi panel</a></p>
</main>
@endsection
