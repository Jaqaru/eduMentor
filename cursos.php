<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/datos.php';

protegerPagina(['docente', 'estudiante']);

$usuario = obtenerUsuarioActual();
$mensajeExito = '';
$error = '';

// Eliminar o archivar un curso (solo su docente)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && esDocente() && ($_POST['accion'] ?? '') === 'eliminar') {
    $resultado = eliminarCurso((int)($_POST['curso_id'] ?? 0), $usuario['id']);
    if ($resultado === 'eliminado') {
        $mensajeExito = 'Curso eliminado: no tenía consultas registradas.';
    } elseif ($resultado === 'archivado') {
        $mensajeExito = 'El curso tenía consultas registradas, por eso se archivó: ya no aparece en la plataforma, pero su historial se conserva.';
    } else {
        $error = 'No se encontró el curso o no te pertenece.';
    }
}

$cursos = obtenerCursosDeUsuario($usuario);

$tituloPagina = "Cursos";
require_once __DIR__ . '/includes/header.php';
?>
<main class="container">
  <div class="acciones-top">
    <div>
      <h2>Asignaturas Académicas</h2>
      <p class="intro"><?php echo esDocente() ? 'Cursos que dictas en la plataforma.' : 'Cursos a los que tu docente te asignó.'; ?></p>
    </div>
    <?php if (esDocente()): ?>
      <div>
        <a href="registrar_curso.php" class="btn">+ Registrar nuevo curso</a>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($mensajeExito !== ''): ?>
    <div class="alerta-exito"><?php echo htmlspecialchars($mensajeExito); ?></div>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <p class="alerta"><?php echo htmlspecialchars($error); ?></p>
  <?php endif; ?>

  <?php if (isset($_GET['mensaje'])): ?>
    <div class="alerta-exito">
      <?php echo htmlspecialchars($_GET['mensaje']); ?>
    </div>
  <?php endif; ?>

  <div class="grid">
    <?php if (empty($cursos)): ?>
      <p class="alerta"><?php echo esDocente() ? 'Aún no registras cursos.' : 'Todavía no estás asignado a ningún curso. Solicita a tu docente que te agregue.'; ?></p>
    <?php endif; ?>
    <?php foreach ($cursos as $c):
      $numMateriales = (int)$c['num_materiales'];
      $numPreguntas = (int)$c['num_preguntas'];
    ?>
      <article class="card">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
          <span class="badge badge-azul">Código: <?php echo htmlspecialchars($c['codigo']); ?></span>
          <span class="badge badge-verde">Ciclo <?php echo htmlspecialchars($c['ciclo']); ?></span>
        </div>
        
        <h3 style="margin-top: 10px;"><?php echo htmlspecialchars($c['nombre']); ?></h3>
        <p style="font-size: 0.92rem; color: #555; margin: 8px 0;"><?php echo htmlspecialchars($c['descripcion']); ?></p>
        
        <div style="background: #f8fafc; border-radius: 6px; padding: 10px; margin: 12px 0; font-size: 0.88rem;">
          <p><strong>Documentos en base de conocimiento:</strong> <?php echo $numMateriales; ?></p>
          <p><strong>Preguntas de autoevaluación:</strong> <?php echo $numPreguntas; ?></p>
        </div>

        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
          <?php if (esDocente()): ?>
            <a href="materiales.php?curso_id=<?php echo $c['id']; ?>" class="btn btn-sm">Gestionar material</a>
            <a href="estudiantes.php?curso_id=<?php echo $c['id']; ?>" class="btn btn-sec btn-sm">Estudiantes</a>
            <a href="editar_curso.php?id=<?php echo (int)$c['id']; ?>" class="btn btn-sec btn-sm">Editar</a>
            <form method="POST" action="cursos.php" style="display:inline"
                  onsubmit="return confirm('¿Eliminar este curso? Si ya tiene consultas de estudiantes se archivará para conservar su historial.');">
<?php echo campoCsrf(); ?>
              <input type="hidden" name="accion" value="eliminar">
              <input type="hidden" name="curso_id" value="<?php echo (int)$c['id']; ?>">
              <button type="submit" class="btn btn-sm" style="background:#c0392b;">Eliminar</button>
            </form>
            <a href="evaluaciones.php?curso_id=<?php echo $c['id']; ?>" class="btn btn-sec btn-sm">Banco de preguntas</a>
          <?php else: ?>
            <a href="asistente.php?curso_id=<?php echo $c['id']; ?>" class="btn btn-sm">Consultar asistente</a>
            <a href="materiales.php?curso_id=<?php echo $c['id']; ?>" class="btn btn-sec btn-sm">Ver material</a>
            <a href="evaluaciones.php?curso_id=<?php echo $c['id']; ?>" class="btn btn-sec btn-sm">Autoevaluación</a>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <p style="margin-top: 20px;"><a href="dashboard.php">&laquo; Volver a mi panel</a></p>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
