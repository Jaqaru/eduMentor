@extends('layouts.app')
@section('titulo', 'Mi panel')

@section('contenido')
<main class="container">

  @if (request('error') === 'acceso_denegado')
    <p class="alerta">No tienes permiso para acceder a esa sección. Se te redirigió a tu panel.</p>
  @endif

  @if ($usuario['rol'] === 'docente')
    <!-- ==========================================
         PANEL DEL DOCENTE: centro de mando
         ========================================== -->
    <section class="banner">
      <div class="banner-txt">
        <span class="banner-etiqueta"><x-icono n="calendario"/> Semestre Académico 2026-I</span>
        <h2>Hola, {{ $primerNombre }}</h2>
        <p>Tienes {{ count($cursos) }} curso(s) a cargo y {{ $stats['total_materiales'] }} documento(s) que el asistente usa como fuente. Tus estudiantes hicieron {{ $stats['total_consultas'] }} consulta(s).</p>
        <div class="banner-acciones">
          <a class="btn btn-claro" href="{{ route('materiales.index') }}"><x-icono n="subir"/> Subir material</a>
          <a class="btn btn-borde-claro" href="{{ route('cursos.create') }}"><x-icono n="mas"/> Registrar curso</a>
        </div>
      </div>
      <svg class="banner-ilus" viewBox="0 0 220 160" aria-hidden="true">
        <rect x="24" y="22" width="112" height="124" rx="10" fill="#fff" opacity=".12"/>
        <rect x="38" y="12" width="112" height="124" rx="10" fill="#fff"/>
        <rect x="54" y="32" width="70" height="7" rx="3.5" fill="#C9D6E3"/>
        <rect x="54" y="48" width="80" height="6" rx="3" fill="#E2E8F0"/>
        <rect x="54" y="61" width="80" height="9" rx="2" fill="#FFD84D"/>
        <rect x="54" y="77" width="64" height="6" rx="3" fill="#E2E8F0"/>
        <rect x="54" y="90" width="76" height="6" rx="3" fill="#E2E8F0"/>
        <rect x="120" y="70" width="86" height="52" rx="12" fill="#1E7E6C"/>
        <path d="M134 110l-8 12 16-8" fill="#1E7E6C"/>
        <rect x="132" y="84" width="54" height="6" rx="3" fill="#fff" opacity=".9"/>
        <rect x="132" y="97" width="38" height="6" rx="3" fill="#fff" opacity=".6"/>
        <circle cx="190" cy="40" r="16" fill="#FFD84D"/>
        <path d="M183 40l5 5 9-10" stroke="#112236" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
    </section>

    <div class="kpis">
      <article class="kpi">
        <span class="kpi-ico ico-azul"><x-icono n="libro"/></span>
        <div class="kpi-dato"><span class="kpi-num">{{ count($cursos) }}</span><span class="kpi-label">Cursos a cargo</span></div>
        <span class="etiqueta">{{ $stats['total_estudiantes'] }} estudiantes asignados</span>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-verde"><x-icono n="archivo"/></span>
        <div class="kpi-dato"><span class="kpi-num">{{ $stats['total_materiales'] }}</span><span class="kpi-label">Documentos autorizados</span></div>
        <span class="etiqueta">{{ $stats['total_fragmentos'] }} fragmentos indexados</span>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-ambar"><x-icono n="mensaje"/></span>
        <div class="kpi-dato"><span class="kpi-num">{{ $stats['total_consultas'] }}</span><span class="kpi-label">Consultas de alumnos</span></div>
        @if ($stats['porcentaje_util'] !== null)
          <div class="barra" title="Respuestas valoradas como útiles"><span style="width:{{ (int)$stats['porcentaje_util'] }}%"></span></div>
          <span class="etiqueta etiqueta-ok">{{ (int)$stats['porcentaje_util'] }} % valoradas como útiles</span>
        @else
          <span class="etiqueta">Aún sin valoraciones</span>
        @endif
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-violeta"><x-icono n="lista"/></span>
        <div class="kpi-dato"><span class="kpi-num">{{ $stats['total_banco_preguntas'] }}</span><span class="kpi-label">Preguntas en el banco</span></div>
        <span class="etiqueta">{{ $tasaAbstencion !== null ? $tasaAbstencion . ' % de consultas sin fuente' : 'Sin consultas registradas' }}</span>
      </article>
    </div>

    <div class="columnas">
      <section class="panel">
        <div class="panel-cab">
          <h3>Cursos activos</h3>
          <a href="{{ route('cursos.index') }}" class="enlace-mas">Ver todos <x-icono n="flecha"/></a>
        </div>
        @if ($cursos->isEmpty())
          <div class="vacio">
            <x-icono n="libro"/>
            <p>Todavía no registras cursos. Registra el primero para empezar a subir material.</p>
            <a class="btn btn-sm" href="{{ route('cursos.create') }}">Registrar curso</a>
          </div>
        @else
          <ul class="lista-cursos">
            @foreach ($cursos as $c)
              @php $unid = count($unidadesPorCurso[$c['id']] ?? []); @endphp
              <li>
                <span class="curso-sello">{{ \App\Support\Texto::iniciales($c['nombre']) }}</span>
                <div class="curso-info">
                  <a href="{{ route('materiales.index', ['curso_id' => $c['id']]) }}"><strong>{{ $c['nombre'] }}</strong></a>
                  <small>Código {{ $c['codigo'] }} · Ciclo {{ $c['ciclo'] }} · {{ (int)$c['num_materiales'] }} materiales · {{ (int)$c['num_preguntas'] }} preguntas</small>
                  <div class="progreso">
                    <div class="barra"><span style="width:{{ (int)round($unid / 3 * 100) }}%"></span></div>
                    <small>{{ $unid }}/3 unidades con material</small>
                  </div>
                </div>
              </li>
            @endforeach
          </ul>
        @endif
      </section>

      <section class="panel">
        <div class="panel-cab">
          <h3>Últimas consultas</h3>
          <a href="{{ route('historial.index') }}" class="enlace-mas">Historial <x-icono n="flecha"/></a>
        </div>
        @if (empty($consultasRecientes))
          <div class="vacio">
            <x-icono n="mensaje"/>
            <p>Cuando tus estudiantes consulten al asistente, sus preguntas aparecerán aquí.</p>
          </div>
        @else
          <ul class="lista-actividad">
            @foreach ($consultasRecientes as $q)
              <li>
                <span class="avatar avatar-sm avatar-estudiante" aria-hidden="true">{{ \App\Support\Texto::iniciales($q['estudiante_nombre']) }}</span>
                <div>
                  <p class="act-texto">{{ mb_strimwidth($q['pregunta'], 0, 90, '…') }}</p>
                  <small>{{ $q['estudiante_nombre'] }} · {{ $q['curso_nombre'] }} · {{ \App\Support\Texto::fecha($q['creado_en']) }}</small>
                </div>
                @if ((int)$q['abstencion'] === 1)
                  <span class="badge badge-amarillo">Sin fuente</span>
                @elseif ($q['utilidad'] === 'util')
                  <span class="badge badge-verde">Útil</span>
                @elseif ($q['utilidad'] !== null)
                  <span class="badge badge-rojo">{{ $q['utilidad'] === 'parcial' ? 'Parcial' : 'No útil' }}</span>
                @else
                  <span class="badge badge-azul">Respondida</span>
                @endif
              </li>
            @endforeach
          </ul>
        @endif
      </section>
    </div>

    <h3 class="titulo-seccion">Herramientas del docente</h3>
    <div class="modulos-grid">
      <a class="modulo" href="{{ route('cursos.index') }}">
        <span class="kpi-ico ico-azul"><x-icono n="libro"/></span>
        <h4>Mis cursos</h4>
        <p>Administra los cursos asignados, sus códigos y descripciones académicas.</p>
        <span class="modulo-pie">Ver mis cursos ({{ count($cursos) }}) <x-icono n="flecha"/></span>
      </a>
      <a class="modulo" href="{{ route('materiales.index') }}">
        <span class="kpi-ico ico-verde"><x-icono n="subir"/></span>
        <h4>Material académico</h4>
        <p>Carga separatas, diapositivas y guías. Su contenido se divide en fragmentos que el asistente usa como base de conocimiento.</p>
        <span class="modulo-pie">Cargar y gestionar materiales <x-icono n="flecha"/></span>
      </a>
      <a class="modulo" href="{{ route('estudiantes.index') }}">
        <span class="kpi-ico ico-celeste"><x-icono n="usuarios"/></span>
        <h4>Estudiantes por curso</h4>
        <p>Asigna a los estudiantes que pueden consultar el material, el asistente y las evaluaciones de cada curso.</p>
        <span class="modulo-pie">Gestionar estudiantes ({{ $stats['total_estudiantes'] }}) <x-icono n="flecha"/></span>
      </a>
      <a class="modulo" href="{{ route('historial.index') }}">
        <span class="kpi-ico ico-ambar"><x-icono n="mensaje"/></span>
        <h4>Preguntas de estudiantes</h4>
        <p>Revisa qué consultan los alumnos, qué respuestas recibieron y cómo las valoraron.</p>
        <span class="modulo-pie">Revisar historial de consultas <x-icono n="flecha"/></span>
      </a>
      <a class="modulo" href="{{ route('evaluaciones.index') }}">
        <span class="kpi-ico ico-violeta"><x-icono n="lista"/></span>
        <h4>Banco de preguntas</h4>
        <p>Crea preguntas de opción múltiple para que los alumnos practiquen con evaluaciones automáticas.</p>
        <span class="modulo-pie">Gestionar banco de preguntas <x-icono n="flecha"/></span>
      </a>
      <a class="modulo" href="{{ route('estadisticas.index') }}">
        <span class="kpi-ico ico-rosa"><x-icono n="grafico"/></span>
        <h4>Estadísticas del asistente</h4>
        <p>Monitorea la utilidad de las respuestas, las consultas sin fuente y los reportes de calidad.</p>
        <span class="modulo-pie">Ver métricas y reportes <x-icono n="flecha"/></span>
      </a>
    </div>

  @elseif ($usuario['rol'] === 'admin')
    <!-- ==========================================
         PANEL DEL ADMINISTRADOR
         ========================================== -->
    <section class="banner banner-admin">
      <div class="banner-txt">
        <span class="banner-etiqueta"><x-icono n="escudo"/> Administración de la plataforma</span>
        <h2>Hola, {{ $primerNombre }}</h2>
        <p>Gestiona las cuentas de docentes y estudiantes. Hay {{ $totalCuentas }} cuentas registradas y {{ $pctActivas }} % están activas.</p>
        <div class="banner-acciones">
          <a class="btn btn-claro" href="{{ route('usuarios.index') }}"><x-icono n="usuario-mas"/> Registrar usuario</a>
          <a class="btn btn-borde-claro" href="{{ route('usuarios.index', ['rol' => 'docente']) }}">Ver docentes</a>
        </div>
      </div>
      <svg class="banner-ilus" viewBox="0 0 220 160" aria-hidden="true">
        <rect x="30" y="20" width="160" height="120" rx="14" fill="#fff"/>
        <circle cx="62" cy="54" r="14" fill="#DCEFEA"/><circle cx="62" cy="50" r="5" fill="#1E7E6C"/><path d="M53 63a9 9 0 0 1 18 0" fill="#1E7E6C"/>
        <rect x="86" y="46" width="70" height="7" rx="3.5" fill="#C9D6E3"/><rect x="86" y="58" width="48" height="6" rx="3" fill="#E2E8F0"/>
        <circle cx="62" cy="98" r="14" fill="#E3EAF5"/><circle cx="62" cy="94" r="5" fill="#16324F"/><path d="M53 107a9 9 0 0 1 18 0" fill="#16324F"/>
        <rect x="86" y="90" width="62" height="7" rx="3.5" fill="#C9D6E3"/><rect x="86" y="102" width="40" height="6" rx="3" fill="#E2E8F0"/>
        <rect x="160" y="88" width="22" height="12" rx="6" fill="#1E7E6C"/><circle cx="176" cy="94" r="4" fill="#fff"/>
        <circle cx="184" cy="26" r="17" fill="#FFD84D"/>
        <path d="M184 15l8 3v6c0 5-3.5 7.5-8 8.5-4.5-1-8-3.5-8-8.5v-6z" fill="#112236"/>
      </svg>
    </section>

    <div class="kpis">
      <article class="kpi">
        <span class="kpi-ico ico-azul"><x-icono n="libro"/></span>
        <div class="kpi-dato"><span class="kpi-num">{{ $resumenUsuarios['docente'] }}</span><span class="kpi-label">Docentes</span></div>
        <span class="etiqueta">{{ $totalCuentas > 0 ? (int)round($resumenUsuarios['docente'] / $totalCuentas * 100) : 0 }} % de las cuentas</span>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-verde"><x-icono n="usuarios"/></span>
        <div class="kpi-dato"><span class="kpi-num">{{ $resumenUsuarios['estudiante'] }}</span><span class="kpi-label">Estudiantes</span></div>
        <span class="etiqueta">{{ $totalCuentas > 0 ? (int)round($resumenUsuarios['estudiante'] / $totalCuentas * 100) : 0 }} % de las cuentas</span>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-celeste"><x-icono n="escudo"/></span>
        <div class="kpi-dato"><span class="kpi-num">{{ $activas }}</span><span class="kpi-label">Cuentas activas</span></div>
        <div class="barra"><span style="width:{{ $pctActivas }}%"></span></div>
        <span class="etiqueta etiqueta-ok">{{ $pctActivas }} % del total</span>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-rojo"><x-icono n="usuario-off"/></span>
        <div class="kpi-dato"><span class="kpi-num">{{ $resumenUsuarios['inactivos'] }}</span><span class="kpi-label">Cuentas desactivadas</span></div>
        <span class="etiqueta {{ $resumenUsuarios['inactivos'] > 0 ? 'etiqueta-alerta' : 'etiqueta-ok' }}">{{ $resumenUsuarios['inactivos'] > 0 ? 'Requieren revisión' : 'Sin cuentas bloqueadas' }}</span>
      </article>
    </div>

    <div class="columnas columnas-2-1">
      <section class="panel">
        <div class="panel-cab">
          <h3>Cuentas registradas recientemente</h3>
          <a href="{{ route('usuarios.index') }}" class="enlace-mas">Gestionar usuarios <x-icono n="flecha"/></a>
        </div>
        <ul class="lista-actividad">
          @foreach ($usuariosRecientes as $u)
            <li>
              <span class="avatar avatar-sm avatar-{{ $u['rol'] }}" aria-hidden="true">{{ \App\Support\Texto::iniciales($u['nombre']) }}</span>
              <div>
                <p class="act-texto"><strong>{{ $u['nombre'] }}</strong></p>
                <small>{{ $u['correo'] }} · {{ \App\Models\Usuario::ROLES[$u['rol']] ?? $u['rol'] }}</small>
              </div>
              <span class="badge {{ (int)$u['activo'] === 1 ? 'badge-verde' : 'badge-rojo' }}">{{ (int)$u['activo'] === 1 ? 'Activa' : 'Desactivada' }}</span>
            </li>
          @endforeach
        </ul>
      </section>

      <section class="panel">
        <div class="panel-cab"><h3>Accesos rápidos</h3></div>
        <div class="accesos">
          <a href="{{ route('usuarios.index') }}"><x-icono n="usuario-mas"/><span>Registrar un usuario</span></a>
          <a href="{{ route('usuarios.index', ['rol' => 'docente']) }}"><x-icono n="libro"/><span>Listar docentes</span></a>
          <a href="{{ route('usuarios.index', ['rol' => 'estudiante']) }}"><x-icono n="usuarios"/><span>Listar estudiantes</span></a>
          <a href="{{ route('usuarios.index', ['rol' => 'admin']) }}"><x-icono n="escudo"/><span>Listar administradores</span></a>
        </div>
        <div class="distribucion">
          <h4>Distribución de cuentas</h4>
          <div class="barra-apilada" aria-hidden="true">
            <span class="seg-azul" style="flex:{{ max(0, $resumenUsuarios['docente']) }}"></span>
            <span class="seg-verde" style="flex:{{ max(0, $resumenUsuarios['estudiante']) }}"></span>
            <span class="seg-ambar" style="flex:{{ max(0, $resumenUsuarios['admin']) }}"></span>
          </div>
          <ul class="leyenda">
            <li><i class="seg-azul"></i>Docentes: {{ $resumenUsuarios['docente'] }}</li>
            <li><i class="seg-verde"></i>Estudiantes: {{ $resumenUsuarios['estudiante'] }}</li>
            <li><i class="seg-ambar"></i>Administradores: {{ $resumenUsuarios['admin'] }}</li>
          </ul>
        </div>
      </section>
    </div>

  @else
    <!-- ==========================================
         PANEL DEL ESTUDIANTE
         ========================================== -->
    <section class="banner banner-asistente">
      <div class="banner-txt">
        <span class="banner-etiqueta"><x-icono n="chispa"/> Asistente RAG</span>
        <h2>Hola, {{ $primerNombre }}. ¿Qué quieres repasar hoy?</h2>
        <p>Pregunta con tus propias palabras sobre tus cursos. El asistente responde con el material de tu docente y te muestra de qué documento salió la respuesta.</p>
        <div class="banner-acciones">
          <a class="btn btn-claro btn-grande" href="{{ route('asistente.index') }}"><x-icono n="chispa"/> Abrir el asistente</a>
          <a class="btn btn-borde-claro" href="{{ route('historial.index') }}">Ver mi historial</a>
        </div>
      </div>
      <a class="chat-preview" href="{{ route('asistente.index') }}" aria-label="Abrir el asistente RAG">
        <span class="cp-cab"><span class="cp-punto"></span> Ejemplo de consulta</span>
        <span class="cp-est">¿Qué es la arquitectura cliente-servidor?</span>
        <span class="cp-ia">Es un modelo en el que un servidor central atiende las solicitudes de los clientes a través de la red…
          <span class="cita"><x-icono n="cita"/> Separata Unidad 1 · fragmento 2</span>
        </span>
        <span class="cp-input">Escribe tu pregunta… <x-icono n="flecha"/></span>
      </a>
    </section>

    <div class="kpis">
      <article class="kpi">
        <span class="kpi-ico ico-azul"><x-icono n="libro"/></span>
        <div class="kpi-dato"><span class="kpi-num">{{ count($cursos) }}</span><span class="kpi-label">Cursos asignados</span></div>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-verde"><x-icono n="mensaje"/></span>
        <div class="kpi-dato"><span class="kpi-num">{{ count($consultasEst) }}</span><span class="kpi-label">Consultas realizadas</span></div>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-violeta"><x-icono n="check"/></span>
        <div class="kpi-dato"><span class="kpi-num">{{ $totalIntentos }}</span><span class="kpi-label">Evaluaciones rendidas</span></div>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-ambar"><x-icono n="trofeo"/></span>
        <div class="kpi-dato"><span class="kpi-num">{{ $mejorNota !== null ? $mejorNota : '—' }}</span><span class="kpi-label">Mejor nota (de 20)</span></div>
      </article>
    </div>

    <div class="columnas">
      <section class="panel">
        <div class="panel-cab">
          <h3>Módulo de autoevaluación</h3>
          <a href="{{ route('evaluaciones.index') }}" class="enlace-mas">Comenzar evaluación <x-icono n="flecha"/></a>
        </div>
        @if ($cursos->isEmpty())
          <div class="vacio"><x-icono n="check"/><p>Aún no estás asignado a ningún curso. Pide a tu docente que te asigne.</p></div>
        @else
          <ul class="lista-cursos">
            @foreach ($cursos as $c)
              @php
                $r = $resumenes[$c['id']] ?? null;
                $mejor = ($r && $r['mejor_nota'] !== null) ? (float) $r['mejor_nota'] : null;
              @endphp
              <li>
                <span class="curso-sello">{{ \App\Support\Texto::iniciales($c['nombre']) }}</span>
                <div class="curso-info">
                  <a href="{{ route('evaluaciones.index', ['curso_id' => $c['id']]) }}"><strong>{{ $c['nombre'] }}</strong></a>
                  <small>
                    @if ($r && (int)$r['intentos'] > 0)
                      {{ (int)$r['intentos'] }} intento(s) · última nota {{ (string)$r['ultima_nota'] }} · {{ (int)$c['num_preguntas'] }} preguntas disponibles
                    @else
                      Sin intentos todavía · {{ (int)$c['num_preguntas'] }} preguntas disponibles
                    @endif
                  </small>
                  <div class="progreso">
                    <div class="barra {{ ($mejor !== null && $mejor < 11) ? 'barra-baja' : '' }}"><span style="width:{{ $mejor !== null ? (int)round($mejor / 20 * 100) : 0 }}%"></span></div>
                    <small>Mejor nota: {{ $mejor !== null ? $mejor . '/20' : '—' }}</small>
                  </div>
                </div>
              </li>
            @endforeach
          </ul>
        @endif
      </section>

      <section class="panel">
        <div class="panel-cab">
          <h3>Mis últimas consultas</h3>
          <a href="{{ route('historial.index') }}" class="enlace-mas">Ver todas <x-icono n="flecha"/></a>
        </div>
        @if (empty($consultasEst))
          <div class="vacio">
            <x-icono n="chispa"/>
            <p>Todavía no haces consultas. Prueba preguntando sobre un tema de tu curso.</p>
            <a class="btn btn-sm" href="{{ route('asistente.index') }}">Hacer mi primera consulta</a>
          </div>
        @else
          <ul class="lista-actividad">
            @foreach (array_slice($consultasEst, 0, 4) as $q)
              <li>
                <span class="kpi-ico ico-verde ico-sm"><x-icono n="mensaje"/></span>
                <div>
                  <p class="act-texto">{{ mb_strimwidth($q['pregunta'], 0, 80, '…') }}</p>
                  <small>{{ $q['curso_nombre'] }} · {{ \App\Support\Texto::fecha($q['creado_en']) }}</small>
                </div>
                @if ((int)$q['abstencion'] === 1)
                  <span class="badge badge-amarillo">Sin fuente</span>
                @else
                  <span class="badge badge-verde">Con fuente</span>
                @endif
              </li>
            @endforeach
          </ul>
        @endif
      </section>
    </div>

    <div class="panel-cab panel-cab-suelto">
      <h3 class="titulo-seccion">Materiales oficiales del curso</h3>
      <a href="{{ route('materiales.index') }}" class="enlace-mas">Ver todo el material <x-icono n="flecha"/></a>
    </div>
    @if ($materialesEst->isEmpty())
      <div class="panel vacio"><x-icono n="archivo"/><p>Tus docentes aún no han subido material para tus cursos.</p></div>
    @else
      <div class="materiales-grid">
        @foreach ($materialesEst as $m)
          @php $ext = \App\Support\Texto::extension($m['archivo']); @endphp
          <a class="material" href="{{ route('materiales.index', ['curso_id' => $m['curso_id']]) }}">
            <span class="material-ext ext-{{ strtolower($ext) }}">{{ $ext }}</span>
            <div>
              <h4>{{ $m['titulo'] }}</h4>
              <small>{{ $m->curso->nombre ?? '' }}</small>
              <div class="material-tags">
                <span class="badge badge-azul">{{ $m['tipo'] }}</span>
                <span class="badge badge-verde">{{ $m['unidad'] }}</span>
              </div>
            </div>
          </a>
        @endforeach
      </div>
    @endif
  @endif
</main>
@endsection
