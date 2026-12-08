<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/datos.php';

// Solo el docente tiene acceso a las estadísticas generales
protegerPagina('docente');

$usuario = obtenerUsuarioActual();
$cursos = obtenerCursosDeUsuario($usuario);
$stats = obtenerEstadisticas(idsCursos($cursos));
$base = $stats['total_valoradas'];   // los porcentajes se calculan sobre las consultas valoradas

$tituloPagina = "Estadísticas del Asistente";
require_once __DIR__ . '/includes/header.php';
?>
<main class="container">
  <div class="acciones-top">
    <div>
      <h2>Métricas y Estadísticas del Asistente RAG</h2>
      <p class="intro">Uso del asistente y valoraciones de los estudiantes en los cursos que dictas.</p>
    </div>
    <div>
      <span class="badge badge-azul">Modalidad actual: búsqueda por palabras clave</span>
    </div>
  </div>

  <!-- Métricas principales -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-num"><?php echo $stats['total_consultas']; ?></div>
      <div class="stat-label">Total de consultas realizadas</div>
    </div>

    <div class="stat-card azul">
      <div class="stat-num"><?php echo $stats['porcentaje_util'] !== null ? $stats['porcentaje_util'] . '%' : 'Sin datos'; ?></div>
      <div class="stat-label">Utilidad percibida (<?php echo $base; ?> valoradas)</div>
    </div>

    <div class="stat-card">
      <div class="stat-num"><?php echo $stats['total_fragmentos']; ?></div>
      <div class="stat-label">Fragmentos indexados en RAG</div>
    </div>

    <div class="stat-card amarillo">
      <div class="stat-num"><?php echo array_sum($stats['reportes']); ?></div>
      <div class="stat-label">Reportes de observación</div>
    </div>

    <div class="stat-card">
      <div class="stat-num"><?php echo $stats['total_abstenciones']; ?></div>
      <div class="stat-label">Consultas sin información (abstenciones)</div>
    </div>

    <div class="stat-card azul">
      <div class="stat-num"><?php echo $stats['tiempo_promedio_ms'] !== null ? $stats['tiempo_promedio_ms'] . ' ms' : '—'; ?></div>
      <div class="stat-label">Tiempo promedio de respuesta</div>
    </div>
  </div>

  <div class="grid">
    <!-- 1. Distribución de Utilidad -->
    <article class="card">
      <h3>Satisfacción de los Estudiantes</h3>
      <p style="font-size: 0.9rem; color: #555; margin-bottom: 15px;">Evaluaciones emitidas tras recibir una respuesta fundamentada con sus fuentes:</p>
      
      <div style="display: flex; flex-direction: column; gap: 10px;">
        <div>
          <div style="display: flex; justify-content: space-between; font-weight: 600; font-size: 0.9rem;">
            <span>👍 Útil: <?php echo $stats['utiles']; ?></span>
            <span><?php echo ($base > 0) ? round(($stats['utiles'] / $base) * 100) : 0; ?>%</span>
          </div>
          <div style="background: #eef2f6; height: 10px; border-radius: 5px; overflow: hidden; margin-top: 4px;">
            <div style="background: #008080; height: 100%; width: <?php echo ($base > 0) ? ($stats['utiles'] / $base) * 100 : 0; ?>%;"></div>
          </div>
        </div>

        <div>
          <div style="display: flex; justify-content: space-between; font-weight: 600; font-size: 0.9rem;">
            <span>😐 Parcialmente útil: <?php echo $stats['parciales']; ?></span>
            <span><?php echo ($base > 0) ? round(($stats['parciales'] / $base) * 100) : 0; ?>%</span>
          </div>
          <div style="background: #eef2f6; height: 10px; border-radius: 5px; overflow: hidden; margin-top: 4px;">
            <div style="background: #f39c12; height: 100%; width: <?php echo ($base > 0) ? ($stats['parciales'] / $base) * 100 : 0; ?>%;"></div>
          </div>
        </div>

        <div>
          <div style="display: flex; justify-content: space-between; font-weight: 600; font-size: 0.9rem;">
            <span>👎 No útil: <?php echo $stats['no_utiles']; ?></span>
            <span><?php echo ($base > 0) ? round(($stats['no_utiles'] / $base) * 100) : 0; ?>%</span>
          </div>
          <div style="background: #eef2f6; height: 10px; border-radius: 5px; overflow: hidden; margin-top: 4px;">
            <div style="background: #e74c3c; height: 100%; width: <?php echo ($base > 0) ? ($stats['no_utiles'] / $base) * 100 : 0; ?>%;"></div>
          </div>
        </div>
      </div>
    </article>

    <!-- 2. Control de Calidad y Reportes RAG -->
    <article class="card">
      <h3>Reportes de Calidad</h3>
      <p style="font-size: 0.9rem; color: #555; margin-bottom: 12px;">Observaciones marcadas por los estudiantes. No reemplazan la evaluación experimental del informe.</p>
      
      <div class="tabla-responsive">
        <table class="tabla">
          <thead>
            <tr>
              <th>Tipo de observación</th>
              <th>Incidentes</th>
              <th>Estado</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>Información incorrecta</td>
              <td><strong><?php echo $stats['reportes']['incorrecta']; ?></strong></td>
              <td><span class="badge <?php echo $stats['reportes']['incorrecta'] === 0 ? 'badge-verde' : 'badge-amarillo'; ?>"><?php echo $stats['reportes']['incorrecta'] === 0 ? 'Sin reportes' : 'Revisar'; ?></span></td>
            </tr>
            <tr>
              <td>Información incompleta</td>
              <td><strong><?php echo $stats['reportes']['incompleta']; ?></strong></td>
              <td><span class="badge <?php echo $stats['reportes']['incompleta'] === 0 ? 'badge-verde' : 'badge-amarillo'; ?>"><?php echo $stats['reportes']['incompleta'] === 0 ? 'Sin reportes' : 'Revisar'; ?></span></td>
            </tr>
            <tr>
              <td>Fuente no relacionada</td>
              <td><strong><?php echo $stats['reportes']['fuente_no_relacionada']; ?></strong></td>
              <td><span class="badge <?php echo $stats['reportes']['fuente_no_relacionada'] === 0 ? 'badge-verde' : 'badge-amarillo'; ?>"><?php echo $stats['reportes']['fuente_no_relacionada'] === 0 ? 'Sin reportes' : 'Revisar'; ?></span></td>
            </tr>
            <tr>
              <td>Respuesta no sustentada (alucinación)</td>
              <td><strong><?php echo $stats['reportes']['no_sustentada']; ?></strong></td>
              <td><span class="badge <?php echo $stats['reportes']['no_sustentada'] === 0 ? 'badge-verde' : 'badge-rojo'; ?>"><?php echo $stats['reportes']['no_sustentada'] === 0 ? 'Sin reportes' : 'Atención'; ?></span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </article>
  </div>

  <!-- Desglose por curso -->
  <h3>Actividad por Asignatura</h3>
  <div class="tabla-responsive">
    <table class="tabla">
      <thead>
        <tr>
          <th>Código</th>
          <th>Nombre del curso</th>
          <th>Ciclo</th>
          <th>Materiales</th>
          <th>Fragmentos</th>
          <th>Consultas</th>
          <th>Estudiantes</th>
          <th>Promedio mejor nota</th>
          <th>Acción</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($stats['por_curso'] as $c): ?>
          <tr>
            <td><code><?php echo htmlspecialchars($c['codigo']); ?></code></td>
            <td><strong><?php echo htmlspecialchars($c['nombre']); ?></strong></td>
            <td>Ciclo <?php echo htmlspecialchars($c['ciclo']); ?></td>
            <td><span class="badge badge-azul"><?php echo (int)$c['materiales']; ?></span></td>
            <td><span class="badge badge-verde"><?php echo (int)$c['fragmentos']; ?></span></td>
            <td><span class="badge badge-amarillo"><?php echo (int)$c['consultas']; ?></span></td>
            <td><?php echo (int)$c['estudiantes']; ?></td>
            <td><?php echo $c['promedio_mejor_nota'] !== null ? number_format((float)$c['promedio_mejor_nota'], 1) : '—'; ?></td>
            <td>
              <a href="estudiantes.php?curso_id=<?php echo (int)$c['id']; ?>" class="btn btn-sec btn-sm">Estudiantes</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <p style="margin-top: 25px;"><a href="dashboard.php">&laquo; Volver a mi panel</a></p>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
