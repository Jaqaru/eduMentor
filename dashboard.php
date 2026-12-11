<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/datos.php';

// Proteger la página: solo usuarios con sesión
protegerPagina();

$usuario = obtenerUsuarioActual();
$cursos = obtenerCursosDeUsuario($usuario);
$resumenUsuarios = esAdmin() ? contarUsuariosPorRol() : null;
$stats = obtenerEstadisticas(esDocente() ? idsCursos($cursos) : []);
$primerNombre = explode(' ', trim($usuario['nombre']))[0];

// ---- Datos adicionales para los paneles (solo lectura, sin cambios en la BD) ----
function fechaCorta($fecha) {
    $t = strtotime((string)$fecha);
    return $t ? date('d/m/Y H:i', $t) : '';
}
function extensionArchivo($archivo) {
    $ext = strtoupper(pathinfo((string)$archivo, PATHINFO_EXTENSION));
    return $ext !== '' ? $ext : 'DOC';
}

if ($usuario['rol'] === 'docente') {
    $ids = idsCursos($cursos);
    $materialesDoc = obtenerMateriales($ids);
    $consultasRecientes = array_slice(obtenerConsultas($ids), 0, 5);
    // Unidades con material por curso (cobertura de las 3 unidades)
    $unidadesPorCurso = [];
    foreach ($materialesDoc as $m) {
        $unidadesPorCurso[$m['curso_id']][$m['unidad']] = true;
    }
    $tasaAbstencion = $stats['total_consultas'] > 0 ? (int)round($stats['total_abstenciones'] / $stats['total_consultas'] * 100) : null;
} elseif ($usuario['rol'] === 'admin') {
    $todosUsuarios = obtenerUsuarios();
    usort($todosUsuarios, fn($a, $b) => strcmp((string)$b['creado_en'], (string)$a['creado_en']) ?: $b['id'] <=> $a['id']);
    $usuariosRecientes = array_slice($todosUsuarios, 0, 5);
    $totalCuentas = count($todosUsuarios);
    $activas = $totalCuentas - $resumenUsuarios['inactivos'];
    $pctActivas = $totalCuentas > 0 ? (int)round($activas / $totalCuentas * 100) : 0;
} else {
    $ids = idsCursos($cursos);
    $materialesEst = array_reverse(obtenerMateriales($ids));
    $consultasEst = obtenerConsultas($ids, (int)$usuario['id']);
    $resumenes = [];
    $totalIntentos = 0;
    $mejorNota = null;
    foreach ($cursos as $c) {
        $r = obtenerResumenEvaluacion((int)$usuario['id'], (int)$c['id']);
        $resumenes[$c['id']] = $r;
        if ($r) {
            $totalIntentos += (int)$r['intentos'];
            if ($r['mejor_nota'] !== null) {
                $mejorNota = max($mejorNota ?? 0, (float)$r['mejor_nota']);
            }
        }
    }
}

$tituloPagina = "Mi panel";
require_once __DIR__ . '/includes/header.php';
?>
<main class="container">

  <?php if (($_GET['error'] ?? '') === 'acceso_denegado'): ?>
    <p class="alerta">No tienes permiso para acceder a esa sección. Se te redirigió a tu panel.</p>
  <?php endif; ?>

  <?php if ($usuario['rol'] === 'docente'): ?>
    <!-- ==========================================
         PANEL DEL DOCENTE: centro de mando
         ========================================== -->
    <section class="banner">
      <div class="banner-txt">
        <span class="banner-etiqueta"><?php echo icono('calendario'); ?> Semestre Académico 2026-I</span>
        <h2>Hola, <?php echo htmlspecialchars($primerNombre); ?></h2>
        <p>Tienes <?php echo count($cursos); ?> curso(s) a cargo y <?php echo $stats['total_materiales']; ?> documento(s) que el asistente usa como fuente. Tus estudiantes hicieron <?php echo $stats['total_consultas']; ?> consulta(s).</p>
        <div class="banner-acciones">
          <a class="btn btn-claro" href="materiales.php"><?php echo icono('subir'); ?> Subir material</a>
          <a class="btn btn-borde-claro" href="registrar_curso.php"><?php echo icono('mas'); ?> Registrar curso</a>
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
        <span class="kpi-ico ico-azul"><?php echo icono('libro'); ?></span>
        <div class="kpi-dato"><span class="kpi-num"><?php echo count($cursos); ?></span><span class="kpi-label">Cursos a cargo</span></div>
        <span class="etiqueta"><?php echo $stats['total_estudiantes']; ?> estudiantes asignados</span>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-verde"><?php echo icono('archivo'); ?></span>
        <div class="kpi-dato"><span class="kpi-num"><?php echo $stats['total_materiales']; ?></span><span class="kpi-label">Documentos autorizados</span></div>
        <span class="etiqueta"><?php echo $stats['total_fragmentos']; ?> fragmentos indexados</span>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-ambar"><?php echo icono('mensaje'); ?></span>
        <div class="kpi-dato"><span class="kpi-num"><?php echo $stats['total_consultas']; ?></span><span class="kpi-label">Consultas de alumnos</span></div>
        <?php if ($stats['porcentaje_util'] !== null): ?>
          <div class="barra" title="Respuestas valoradas como útiles"><span style="width:<?php echo (int)$stats['porcentaje_util']; ?>%"></span></div>
          <span class="etiqueta etiqueta-ok"><?php echo (int)$stats['porcentaje_util']; ?> % valoradas como útiles</span>
        <?php else: ?>
          <span class="etiqueta">Aún sin valoraciones</span>
        <?php endif; ?>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-violeta"><?php echo icono('lista'); ?></span>
        <div class="kpi-dato"><span class="kpi-num"><?php echo $stats['total_banco_preguntas']; ?></span><span class="kpi-label">Preguntas en el banco</span></div>
        <span class="etiqueta"><?php echo $tasaAbstencion !== null ? $tasaAbstencion . ' % de consultas sin fuente' : 'Sin consultas registradas'; ?></span>
      </article>
    </div>

    <div class="columnas">
      <section class="panel">
        <div class="panel-cab">
          <h3>Cursos activos</h3>
          <a href="cursos.php" class="enlace-mas">Ver todos <?php echo icono('flecha'); ?></a>
        </div>
        <?php if (empty($cursos)): ?>
          <div class="vacio">
            <?php echo icono('libro'); ?>
            <p>Todavía no registras cursos. Registra el primero para empezar a subir material.</p>
            <a class="btn btn-sm" href="registrar_curso.php">Registrar curso</a>
          </div>
        <?php else: ?>
          <ul class="lista-cursos">
            <?php foreach ($cursos as $c):
              $unid = count($unidadesPorCurso[$c['id']] ?? []); ?>
              <li>
                <span class="curso-sello"><?php echo htmlspecialchars(iniciales($c['nombre'])); ?></span>
                <div class="curso-info">
                  <a href="materiales.php?curso_id=<?php echo (int)$c['id']; ?>"><strong><?php echo htmlspecialchars($c['nombre']); ?></strong></a>
                  <small>Código <?php echo htmlspecialchars($c['codigo']); ?> · Ciclo <?php echo htmlspecialchars($c['ciclo']); ?> · <?php echo (int)$c['num_materiales']; ?> materiales · <?php echo (int)$c['num_preguntas']; ?> preguntas</small>
                  <div class="progreso">
                    <div class="barra"><span style="width:<?php echo (int)round($unid / 3 * 100); ?>%"></span></div>
                    <small><?php echo $unid; ?>/3 unidades con material</small>
                  </div>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>

      <section class="panel">
        <div class="panel-cab">
          <h3>Últimas consultas</h3>
          <a href="historial.php" class="enlace-mas">Historial <?php echo icono('flecha'); ?></a>
        </div>
        <?php if (empty($consultasRecientes)): ?>
          <div class="vacio">
            <?php echo icono('mensaje'); ?>
            <p>Cuando tus estudiantes consulten al asistente, sus preguntas aparecerán aquí.</p>
          </div>
        <?php else: ?>
          <ul class="lista-actividad">
            <?php foreach ($consultasRecientes as $q): ?>
              <li>
                <span class="avatar avatar-sm avatar-estudiante" aria-hidden="true"><?php echo htmlspecialchars(iniciales($q['estudiante_nombre'])); ?></span>
                <div>
                  <p class="act-texto"><?php echo htmlspecialchars(mb_strimwidth($q['pregunta'], 0, 90, '…')); ?></p>
                  <small><?php echo htmlspecialchars($q['estudiante_nombre']); ?> · <?php echo htmlspecialchars($q['curso_nombre']); ?> · <?php echo fechaCorta($q['creado_en']); ?></small>
                </div>
                <?php if ((int)$q['abstencion'] === 1): ?>
                  <span class="badge badge-amarillo">Sin fuente</span>
                <?php elseif ($q['utilidad'] === 'util'): ?>
                  <span class="badge badge-verde">Útil</span>
                <?php elseif ($q['utilidad'] !== null): ?>
                  <span class="badge badge-rojo"><?php echo $q['utilidad'] === 'parcial' ? 'Parcial' : 'No útil'; ?></span>
                <?php else: ?>
                  <span class="badge badge-azul">Respondida</span>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>

    <h3 class="titulo-seccion">Herramientas del docente</h3>
    <div class="modulos-grid">
      <a class="modulo" href="cursos.php">
        <span class="kpi-ico ico-azul"><?php echo icono('libro'); ?></span>
        <h4>Mis cursos</h4>
        <p>Administra los cursos asignados, sus códigos y descripciones académicas.</p>
        <span class="modulo-pie">Ver mis cursos (<?php echo count($cursos); ?>) <?php echo icono('flecha'); ?></span>
      </a>
      <a class="modulo" href="materiales.php">
        <span class="kpi-ico ico-verde"><?php echo icono('subir'); ?></span>
        <h4>Material académico</h4>
        <p>Carga separatas, diapositivas y guías. Su contenido se divide en fragmentos que el asistente usa como base de conocimiento.</p>
        <span class="modulo-pie">Cargar y gestionar materiales <?php echo icono('flecha'); ?></span>
      </a>
      <a class="modulo" href="estudiantes.php">
        <span class="kpi-ico ico-celeste"><?php echo icono('usuarios'); ?></span>
        <h4>Estudiantes por curso</h4>
        <p>Asigna a los estudiantes que pueden consultar el material, el asistente y las evaluaciones de cada curso.</p>
        <span class="modulo-pie">Gestionar estudiantes (<?php echo $stats['total_estudiantes']; ?>) <?php echo icono('flecha'); ?></span>
      </a>
      <a class="modulo" href="historial.php">
        <span class="kpi-ico ico-ambar"><?php echo icono('mensaje'); ?></span>
        <h4>Preguntas de estudiantes</h4>
        <p>Revisa qué consultan los alumnos, qué respuestas recibieron y cómo las valoraron.</p>
        <span class="modulo-pie">Revisar historial de consultas <?php echo icono('flecha'); ?></span>
      </a>
      <a class="modulo" href="evaluaciones.php">
        <span class="kpi-ico ico-violeta"><?php echo icono('lista'); ?></span>
        <h4>Banco de preguntas</h4>
        <p>Crea preguntas de opción múltiple para que los alumnos practiquen con evaluaciones automáticas.</p>
        <span class="modulo-pie">Gestionar banco de preguntas <?php echo icono('flecha'); ?></span>
      </a>
      <a class="modulo" href="estadisticas.php">
        <span class="kpi-ico ico-rosa"><?php echo icono('grafico'); ?></span>
        <h4>Estadísticas del asistente</h4>
        <p>Monitorea la utilidad de las respuestas, las consultas sin fuente y los reportes de calidad.</p>
        <span class="modulo-pie">Ver métricas y reportes <?php echo icono('flecha'); ?></span>
      </a>
    </div>

  <?php elseif ($usuario['rol'] === 'admin'): ?>
    <!-- ==========================================
         PANEL DEL ADMINISTRADOR
         ========================================== -->
    <section class="banner banner-admin">
      <div class="banner-txt">
        <span class="banner-etiqueta"><?php echo icono('escudo'); ?> Administración de la plataforma</span>
        <h2>Hola, <?php echo htmlspecialchars($primerNombre); ?></h2>
        <p>Gestiona las cuentas de docentes y estudiantes. Hay <?php echo $totalCuentas; ?> cuentas registradas y <?php echo $pctActivas; ?> % están activas.</p>
        <div class="banner-acciones">
          <a class="btn btn-claro" href="usuarios.php"><?php echo icono('usuario-mas'); ?> Registrar usuario</a>
          <a class="btn btn-borde-claro" href="usuarios.php?rol=docente">Ver docentes</a>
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
        <span class="kpi-ico ico-azul"><?php echo icono('libro'); ?></span>
        <div class="kpi-dato"><span class="kpi-num"><?php echo $resumenUsuarios['docente']; ?></span><span class="kpi-label">Docentes</span></div>
        <span class="etiqueta"><?php echo $totalCuentas > 0 ? (int)round($resumenUsuarios['docente'] / $totalCuentas * 100) : 0; ?> % de las cuentas</span>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-verde"><?php echo icono('usuarios'); ?></span>
        <div class="kpi-dato"><span class="kpi-num"><?php echo $resumenUsuarios['estudiante']; ?></span><span class="kpi-label">Estudiantes</span></div>
        <span class="etiqueta"><?php echo $totalCuentas > 0 ? (int)round($resumenUsuarios['estudiante'] / $totalCuentas * 100) : 0; ?> % de las cuentas</span>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-celeste"><?php echo icono('escudo'); ?></span>
        <div class="kpi-dato"><span class="kpi-num"><?php echo $activas; ?></span><span class="kpi-label">Cuentas activas</span></div>
        <div class="barra"><span style="width:<?php echo $pctActivas; ?>%"></span></div>
        <span class="etiqueta etiqueta-ok"><?php echo $pctActivas; ?> % del total</span>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-rojo"><?php echo icono('usuario-off'); ?></span>
        <div class="kpi-dato"><span class="kpi-num"><?php echo $resumenUsuarios['inactivos']; ?></span><span class="kpi-label">Cuentas desactivadas</span></div>
        <span class="etiqueta <?php echo $resumenUsuarios['inactivos'] > 0 ? 'etiqueta-alerta' : 'etiqueta-ok'; ?>"><?php echo $resumenUsuarios['inactivos'] > 0 ? 'Requieren revisión' : 'Sin cuentas bloqueadas'; ?></span>
      </article>
    </div>

    <div class="columnas columnas-2-1">
      <section class="panel">
        <div class="panel-cab">
          <h3>Cuentas registradas recientemente</h3>
          <a href="usuarios.php" class="enlace-mas">Gestionar usuarios <?php echo icono('flecha'); ?></a>
        </div>
        <ul class="lista-actividad">
          <?php foreach ($usuariosRecientes as $u): ?>
            <li>
              <span class="avatar avatar-sm avatar-<?php echo htmlspecialchars($u['rol']); ?>" aria-hidden="true"><?php echo htmlspecialchars(iniciales($u['nombre'])); ?></span>
              <div>
                <p class="act-texto"><strong><?php echo htmlspecialchars($u['nombre']); ?></strong></p>
                <small><?php echo htmlspecialchars($u['correo']); ?> · <?php echo htmlspecialchars($nombresRol[$u['rol']] ?? $u['rol']); ?></small>
              </div>
              <span class="badge <?php echo (int)$u['activo'] === 1 ? 'badge-verde' : 'badge-rojo'; ?>"><?php echo (int)$u['activo'] === 1 ? 'Activa' : 'Desactivada'; ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>

      <section class="panel">
        <div class="panel-cab"><h3>Accesos rápidos</h3></div>
        <div class="accesos">
          <a href="usuarios.php"><?php echo icono('usuario-mas'); ?><span>Registrar un usuario</span></a>
          <a href="usuarios.php?rol=docente"><?php echo icono('libro'); ?><span>Listar docentes</span></a>
          <a href="usuarios.php?rol=estudiante"><?php echo icono('usuarios'); ?><span>Listar estudiantes</span></a>
          <a href="usuarios.php?rol=admin"><?php echo icono('escudo'); ?><span>Listar administradores</span></a>
        </div>
        <div class="distribucion">
          <h4>Distribución de cuentas</h4>
          <div class="barra-apilada" aria-hidden="true">
            <span class="seg-azul" style="flex:<?php echo max(0, $resumenUsuarios['docente']); ?>"></span>
            <span class="seg-verde" style="flex:<?php echo max(0, $resumenUsuarios['estudiante']); ?>"></span>
            <span class="seg-ambar" style="flex:<?php echo max(0, $resumenUsuarios['admin']); ?>"></span>
          </div>
          <ul class="leyenda">
            <li><i class="seg-azul"></i>Docentes: <?php echo $resumenUsuarios['docente']; ?></li>
            <li><i class="seg-verde"></i>Estudiantes: <?php echo $resumenUsuarios['estudiante']; ?></li>
            <li><i class="seg-ambar"></i>Administradores: <?php echo $resumenUsuarios['admin']; ?></li>
          </ul>
        </div>
      </section>
    </div>

  <?php else: ?>
    <!-- ==========================================
         PANEL DEL ESTUDIANTE
         ========================================== -->
    <section class="banner banner-asistente">
      <div class="banner-txt">
        <span class="banner-etiqueta"><?php echo icono('chispa'); ?> Asistente RAG</span>
        <h2>Hola, <?php echo htmlspecialchars($primerNombre); ?>. ¿Qué quieres repasar hoy?</h2>
        <p>Pregunta con tus propias palabras sobre tus cursos. El asistente responde con el material de tu docente y te muestra de qué documento salió la respuesta.</p>
        <div class="banner-acciones">
          <a class="btn btn-claro btn-grande" href="asistente.php"><?php echo icono('chispa'); ?> Abrir el asistente</a>
          <a class="btn btn-borde-claro" href="historial.php">Ver mi historial</a>
        </div>
      </div>
      <a class="chat-preview" href="asistente.php" aria-label="Abrir el asistente RAG">
        <span class="cp-cab"><span class="cp-punto"></span> Ejemplo de consulta</span>
        <span class="cp-est">¿Qué es la arquitectura cliente-servidor?</span>
        <span class="cp-ia">Es un modelo en el que un servidor central atiende las solicitudes de los clientes a través de la red…
          <span class="cita"><?php echo icono('cita'); ?> Separata Unidad 1 · fragmento 2</span>
        </span>
        <span class="cp-input">Escribe tu pregunta… <?php echo icono('flecha'); ?></span>
      </a>
    </section>

    <div class="kpis">
      <article class="kpi">
        <span class="kpi-ico ico-azul"><?php echo icono('libro'); ?></span>
        <div class="kpi-dato"><span class="kpi-num"><?php echo count($cursos); ?></span><span class="kpi-label">Cursos asignados</span></div>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-verde"><?php echo icono('mensaje'); ?></span>
        <div class="kpi-dato"><span class="kpi-num"><?php echo count($consultasEst); ?></span><span class="kpi-label">Consultas realizadas</span></div>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-violeta"><?php echo icono('check'); ?></span>
        <div class="kpi-dato"><span class="kpi-num"><?php echo $totalIntentos; ?></span><span class="kpi-label">Evaluaciones rendidas</span></div>
      </article>
      <article class="kpi">
        <span class="kpi-ico ico-ambar"><?php echo icono('trofeo'); ?></span>
        <div class="kpi-dato"><span class="kpi-num"><?php echo $mejorNota !== null ? htmlspecialchars((string)$mejorNota) : '—'; ?></span><span class="kpi-label">Mejor nota (de 20)</span></div>
      </article>
    </div>

    <div class="columnas">
      <section class="panel">
        <div class="panel-cab">
          <h3>Módulo de autoevaluación</h3>
          <a href="evaluaciones.php" class="enlace-mas">Comenzar evaluación <?php echo icono('flecha'); ?></a>
        </div>
        <?php if (empty($cursos)): ?>
          <div class="vacio"><?php echo icono('check'); ?><p>Aún no estás asignado a ningún curso. Pide a tu docente que te asigne.</p></div>
        <?php else: ?>
          <ul class="lista-cursos">
            <?php foreach ($cursos as $c):
              $r = $resumenes[$c['id']] ?? null;
              $mejor = ($r && $r['mejor_nota'] !== null) ? (float)$r['mejor_nota'] : null; ?>
              <li>
                <span class="curso-sello"><?php echo htmlspecialchars(iniciales($c['nombre'])); ?></span>
                <div class="curso-info">
                  <a href="evaluaciones.php?curso_id=<?php echo (int)$c['id']; ?>"><strong><?php echo htmlspecialchars($c['nombre']); ?></strong></a>
                  <small>
                    <?php if ($r && (int)$r['intentos'] > 0): ?>
                      <?php echo (int)$r['intentos']; ?> intento(s) · última nota <?php echo htmlspecialchars((string)$r['ultima_nota']); ?> · <?php echo (int)$c['num_preguntas']; ?> preguntas disponibles
                    <?php else: ?>
                      Sin intentos todavía · <?php echo (int)$c['num_preguntas']; ?> preguntas disponibles
                    <?php endif; ?>
                  </small>
                  <div class="progreso">
                    <div class="barra <?php echo ($mejor !== null && $mejor < 11) ? 'barra-baja' : ''; ?>"><span style="width:<?php echo $mejor !== null ? (int)round($mejor / 20 * 100) : 0; ?>%"></span></div>
                    <small>Mejor nota: <?php echo $mejor !== null ? htmlspecialchars((string)$mejor) . '/20' : '—'; ?></small>
                  </div>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>

      <section class="panel">
        <div class="panel-cab">
          <h3>Mis últimas consultas</h3>
          <a href="historial.php" class="enlace-mas">Ver todas <?php echo icono('flecha'); ?></a>
        </div>
        <?php if (empty($consultasEst)): ?>
          <div class="vacio">
            <?php echo icono('chispa'); ?>
            <p>Todavía no haces consultas. Prueba preguntando sobre un tema de tu curso.</p>
            <a class="btn btn-sm" href="asistente.php">Hacer mi primera consulta</a>
          </div>
        <?php else: ?>
          <ul class="lista-actividad">
            <?php foreach (array_slice($consultasEst, 0, 4) as $q): ?>
              <li>
                <span class="kpi-ico ico-verde ico-sm"><?php echo icono('mensaje'); ?></span>
                <div>
                  <p class="act-texto"><?php echo htmlspecialchars(mb_strimwidth($q['pregunta'], 0, 80, '…')); ?></p>
                  <small><?php echo htmlspecialchars($q['curso_nombre']); ?> · <?php echo fechaCorta($q['creado_en']); ?></small>
                </div>
                <?php if ((int)$q['abstencion'] === 1): ?>
                  <span class="badge badge-amarillo">Sin fuente</span>
                <?php else: ?>
                  <span class="badge badge-verde">Con fuente</span>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>

    <div class="panel-cab panel-cab-suelto">
      <h3 class="titulo-seccion">Materiales oficiales del curso</h3>
      <a href="materiales.php" class="enlace-mas">Ver todo el material <?php echo icono('flecha'); ?></a>
    </div>
    <?php if (empty($materialesEst)): ?>
      <div class="panel vacio"><?php echo icono('archivo'); ?><p>Tus docentes aún no han subido material para tus cursos.</p></div>
    <?php else: ?>
      <div class="materiales-grid">
        <?php foreach (array_slice($materialesEst, 0, 6) as $m):
          $ext = extensionArchivo($m['archivo']); ?>
          <a class="material" href="materiales.php?curso_id=<?php echo (int)$m['curso_id']; ?>">
            <span class="material-ext ext-<?php echo strtolower(htmlspecialchars($ext)); ?>"><?php echo htmlspecialchars($ext); ?></span>
            <div>
              <h4><?php echo htmlspecialchars($m['titulo']); ?></h4>
              <small><?php echo htmlspecialchars($m['curso_nombre']); ?></small>
              <div class="material-tags">
                <span class="badge badge-azul"><?php echo htmlspecialchars($m['tipo']); ?></span>
                <span class="badge badge-verde"><?php echo htmlspecialchars($m['unidad']); ?></span>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
