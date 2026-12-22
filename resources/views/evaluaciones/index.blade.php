@extends('layouts.app')
@section('titulo', auth()->user()->esDocente() ? 'Banco de preguntas' : 'Evaluaciones')

@section('contenido')
<main class="container">
  <div class="acciones-top">
    <div>
      <h2>{{ auth()->user()->esDocente() ? 'Gestión de Banco de Preguntas' : 'Autoevaluación del Curso' }}</h2>
      <p class="intro">
        {{ auth()->user()->esDocente() 
          ? 'Administra los reactivos y preguntas de opción múltiple para que los estudiantes comprueben su aprendizaje.' 
          : 'Responde las preguntas generadas a partir de los materiales oficiales del curso para medir tu rendimiento.' }}
      </p>
    </div>
    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
      @if (auth()->user()->esDocente() && $cursos->isNotEmpty())
        <button type="button" class="btn" data-abrir-modal="modalNuevaPregunta" data-sub="{{ $cursoActual['nombre'] ?? '' }}" style="margin:0">+ Nueva pregunta</button>
      @endif
      <form method="GET" action="{{ route('evaluaciones.index') }}" style="display: flex; gap: 8px; align-items: center;">
        <label for="curso_id" style="font-weight: 600;">Asignatura:</label>
        <select name="curso_id" id="curso_id" class="input-control" style="width: auto;" onchange="this.form.submit()">
          @foreach ($cursos as $c)
            <option value="{{ $c['id'] }}" @selected($cursoId === (int) $c['id'])>
              {{ $c['nombre'] }}
            </option>
          @endforeach
        </select>
      </form>
    </div>
  </div>


  @if ($cursos->isEmpty())
    <p class="alerta">{{ auth()->user()->esDocente() ? 'Primero registra un curso en "Mis cursos".' : 'Todavía no estás asignado a ningún curso.' }}</p>

  @elseif (auth()->user()->esDocente())
    <!-- ==========================================
         VISTA DEL DOCENTE: BANCO DE PREGUNTAS
         ========================================== -->
    <h3>Preguntas registradas en este curso ({{ count($preguntas) }})</h3>
    @if ($preguntas->isEmpty())
      <p class="alerta">No hay preguntas registradas aún para este curso. Usa el botón «+ Nueva pregunta» para agregar la primera.</p>
    @else
      <div style="display: flex; flex-direction: column; gap: 15px;">
        @foreach ($preguntas as $idx => $p)
          <div class="card" style="border-left: 4px solid var(--verde);">
            <h4>#{{ ($idx + 1) }}: {{ $p['enunciado'] }}</h4>
            <ul style="margin: 8px 0 0 18px; font-size: 0.92rem;">
              @foreach ($p['opciones'] as $o)
                <li style="{{ $o['es_correcta'] ? 'color:#006655;font-weight:600;' : 'color:#666;' }}">
                  {{ $o['texto'] }}{{ $o['es_correcta'] ? ' ✓ (correcta)' : '' }}
                </li>
              @endforeach
            </ul>
            @if (!empty($p['explicacion']))
              <p style="font-size: 0.85rem; color: #555; margin-top: 6px;"><em>Fundamento: {{ $p['explicacion'] }}</em></p>
            @endif
            <div style="margin-top: 10px; display: flex; gap: 6px;">
              @php
                $correcta = $p->opciones->firstWhere('es_correcta', true);
                $incorrectas = $p->opciones->where('es_correcta', false)->values();
              @endphp
              <button type="button" class="btn btn-sec btn-sm"
                      data-abrir-modal="modalEditarPregunta"
                      data-sub="Pregunta #{{ $idx + 1 }}"
                      data-campos="{{ json_encode([
                        'enunciado' => $p['enunciado'],
                        'opcion_correcta' => $correcta->texto ?? '',
                        'distractor1' => $incorrectas[0]->texto ?? '',
                        'distractor2' => $incorrectas[1]->texto ?? '',
                        'distractor3' => $incorrectas[2]->texto ?? '',
                        'explicacion' => $p['explicacion'] ?? '',
                      ]) }}"
                      data-acciones="{{ json_encode(['principal' => route('preguntas.update', $p)]) }}">Editar</button>
              <form method="POST" action="{{ route('preguntas.destroy', $p) }}" style="display:inline"
                    data-confirmar="¿Eliminar la pregunta #{{ $idx + 1 }} y sus alternativas? Esta acción no se puede deshacer."
                    data-confirmar-titulo="Eliminar pregunta" data-confirmar-boton="Eliminar">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-peligro">Eliminar</button>
              </form>
            </div>
          </div>
        @endforeach
      </div>
    @endif

    {{-- Ventanas: nueva pregunta y editar pregunta --}}
    <x-modal id="modalNuevaPregunta" titulo="Nueva pregunta" ancho="grande">
      <form action="{{ route('preguntas.store') }}" method="POST" class="form">
        @csrf
        <x-modal-campos id="modalNuevaPregunta"/>
        @include('evaluaciones._campos-pregunta', ['prefijo' => 'n_'])
        <div class="modal-acciones">
          <button type="button" class="btn btn-sec" data-cerrar-modal>Cancelar</button>
          <button type="submit" class="btn">Guardar pregunta</button>
        </div>
      </form>
    </x-modal>

    <x-modal id="modalEditarPregunta" titulo="Editar pregunta" ancho="grande">
      <form method="POST" class="form" data-form="principal">
        @csrf
        @method('PUT')
        <x-modal-campos id="modalEditarPregunta"/>
        @include('evaluaciones._campos-pregunta', ['prefijo' => 'e_'])
        <div class="modal-acciones">
          <button type="button" class="btn btn-sec" data-cerrar-modal>Cancelar</button>
          <button type="submit" class="btn">Guardar cambios</button>
        </div>
      </form>
    </x-modal>

    <h3 style="margin-top: 30px;">Seguimiento de estudiantes ({{ count($seguimiento) }})</h3>
    @if (empty($seguimiento))
      <p class="alerta">No hay estudiantes asignados a este curso. Asígnalos desde <a href="{{ route('estudiantes.index', ['curso_id' => $cursoId]) }}">Estudiantes</a>.</p>
    @else
      <div class="tabla-responsive">
        <table class="tabla">
          <thead><tr><th>Estudiante</th><th>Intentos</th><th>Última nota</th><th>Mejor nota</th><th>Último intento</th></tr></thead>
          <tbody>
            @foreach ($seguimiento as $e)
              <tr>
                <td>{{ $e['nombre'] }}</td>
                <td>{{ (int)$e['intentos'] }}</td>
                <td>{{ $e['ultima_nota'] !== null ? $e['ultima_nota'] : '—' }}</td>
                <td>{{ $e['mejor_nota'] !== null ? $e['mejor_nota'] : '—' }}</td>
                <td>{{ $e['ultimo_intento_en'] !== null ? $e['ultimo_intento_en'] : '—' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif

  @else
    <!-- ==========================================
         VISTA DEL ESTUDIANTE: AUTOEVALUACIÓN
         ========================================== -->
    @if ($resumen && (int)$resumen['intentos'] > 0 && $resultadoQuiz === null)
      <div class="card" style="margin-bottom: 20px;">
        <strong>Tu avance en este curso:</strong>
        {{ (int)$resumen['intentos'] }} intento(s) ·
        última nota {{ $resumen['ultima_nota'] }}/20 ·
        mejor nota {{ $resumen['mejor_nota'] }}/20
      </div>
    @endif
    @if ($resultadoQuiz !== null)
      <div class="card" style="border-top: 5px solid {{ ($resultadoQuiz['nota'] >= 11) ? '#2ecc71' : '#e74c3c' }}; margin-bottom: 25px;">
        <h3>Resultado de la Evaluación</h3>
        <p style="font-size: 1.2rem; margin: 10px 0;">
          Calificación obtenida: <strong>{{ $resultadoQuiz['nota'] }} / 20</strong> 
          ({{ $resultadoQuiz['correctas'] }} de {{ $resultadoQuiz['total'] }} aciertos)
        </p>

        @if ($resultadoQuiz['nota'] >= 11)
          <p class="alerta-exito">¡Buen trabajo! Has demostrado dominio de los conceptos autorizados en este curso.</p>
        @else
          <p class="alerta">Revisa las explicaciones de los reactivos y utiliza el Asistente RAG para reforzar los temas de la separata.</p>
        @endif

        <div style="margin-top: 20px;">
          <h4>Revisión de respuestas:</h4>
          @foreach ($resultadoQuiz['detalles'] as $idx => $d)
            <div class="card" style="margin-top: 12px; border-left: 4px solid {{ $d['es_correcta'] ? '#2ecc71' : '#e74c3c' }};">
              <p><strong>Pregunta #{{ ($idx + 1) }}:</strong> {{ $d['enunciado'] }}</p>
              <p style="margin: 6px 0;">
                Tu respuesta: 
                <span style="color: {{ $d['es_correcta'] ? '#1e8449' : '#c0392b' }}; font-weight: 600;">
                  {{ !empty($d['respuesta_dada']) ? $d['respuesta_dada'] : '(Sin responder)' }}
                  {{ $d['es_correcta'] ? '✓ Correcto' : '✗ Incorrecto' }}
                </span>
              </p>
              @if (!$d['es_correcta'])
                <p style="color: #1e8449;"><strong>Respuesta correcta:</strong> {{ $d['opcion_correcta'] }}</p>
              @endif
              @if (!empty($d['explicacion']))
                <div class="quiz-explicacion">{{ $d['explicacion'] }}</div>
              @endif
            </div>
          @endforeach
        </div>

        <div style="margin-top: 20px;">
          <a href="{{ route('evaluaciones.index', ['curso_id' => $cursoId]) }}" class="btn">Intentar de nuevo</a>
          <a href="{{ route('asistente.index', ['curso_id' => $cursoId]) }}" class="btn btn-sec">Preguntar al Asistente RAG</a>
        </div>
      </div>

    @elseif ($preguntas->isEmpty())
      <div class="card">
        <p class="alerta">El docente todavía no ha configurado preguntas de evaluación para este curso.</p>
        <p><a href="{{ route('asistente.index', ['curso_id' => $cursoId]) }}" class="btn">Consultar al Asistente</a></p>
      </div>

    @else
      <form action="{{ route('evaluaciones.calificar') }}" method="POST" data-cargando="Calificando…">
        @csrf
        <input type="hidden" name="curso_id" value="{{ $cursoId }}">

        <p class="intro">
          Evaluación práctica de <strong>{{ $cursoActual['nombre'] }}</strong>. 
          Selecciona la respuesta que consideres correcta para cada una de las siguientes {{ count($preguntas) }} preguntas:
        </p>

        @foreach ($preguntas as $idx => $p)
          @php $opciones = $p->opciones->shuffle(); @endphp
          <div class="quiz-card">
            <p class="quiz-pregunta">Pregunta {{ ($idx + 1) }}: {{ $p['enunciado'] }}</p>
            
            @foreach ($opciones as $opc)
              <label class="quiz-opcion">
                <input type="radio" name="resp[{{ (int)$p['id'] }}]" value="{{ (int)$opc['id'] }}" required>
                {{ $opc['texto'] }}
              </label>
            @endforeach
          </div>
        @endforeach

        <button type="submit" class="btn-submit" style="margin-top: 15px; font-size: 1.05rem;">
          Enviar y Calificar Evaluación
        </button>
      </form>
    @endif
  @endif

  <p style="margin-top: 25px;"><a href="{{ route('panel') }}">&laquo; Volver a mi panel</a></p>
</main>
@endsection
