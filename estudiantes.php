<?php
/**
 * EduMentor RAG - Asignación de estudiantes a cursos (tabla estudiante_curso)
 * Solo el docente del curso puede asignar o retirar estudiantes.
 */
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/datos.php';

protegerPagina('docente');

$usuario = obtenerUsuarioActual();
$cursos = obtenerCursosDeUsuario($usuario);
$cursoId = (int)($_GET['curso_id'] ?? ($_POST['curso_id'] ?? ($cursos[0]['id'] ?? 0)));
$cursoPermitido = puedeAccederCurso($usuario, $cursoId);
if (!$cursoPermitido) {
    $cursoId = (int)($cursos[0]['id'] ?? 0);
}

$mensajeExito = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cursoPermitido) {
    $accion = $_POST['accion'] ?? '';
    if ($accion === 'asignar') {
        $correo = trim($_POST['correo'] ?? '');
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error = 'Ingresa un correo válido.';
        } else {
            $error = asignarEstudianteACurso($cursoId, $correo);
            if ($error === '') {
                $mensajeExito = 'Estudiante asignado al curso.';
            }
        }
    } elseif ($accion === 'retirar') {
        if (retirarEstudianteDeCurso($cursoId, (int)($_POST['estudiante_id'] ?? 0))) {
            $mensajeExito = 'Estudiante retirado del curso.';
        } else {
            $error = 'No se encontró la asignación.';
        }
    }
}

$cursoActual = $cursoId > 0 ? obtenerCursoPorId($cursoId) : null;
$estudiantes = $cursoId > 0 ? obtenerEstudiantesDeCurso($cursoId) : [];

$tituloPagina = "Estudiantes por curso";
require_once __DIR__ . '/includes/header.php';
?>
<main class="container">
  <div class="acciones-top">
    <div>
      <h2>Estudiantes por Curso</h2>
      <p class="intro">Solo los estudiantes asignados pueden ver el material, consultar al asistente y resolver las evaluaciones del curso.</p>
    </div>
    <?php if (!empty($cursos)): ?>
      <div>
        <form method="GET" action="estudiantes.php" style="display: flex; gap: 8px; align-items: center;">
          <label for="curso_id" style="font-weight: 600;">Curso:</label>
          <select name="curso_id" id="curso_id" class="input-control" style="width: auto;" onchange="this.form.submit()">
            <?php foreach ($cursos as $c): ?>
              <option value="<?php echo (int)$c['id']; ?>" <?php echo ($cursoId === (int)$c['id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($c['nombre']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($mensajeExito !== ''): ?>
    <div class="alerta-exito"><?php echo htmlspecialchars($mensajeExito); ?></div>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <p class="alerta"><?php echo htmlspecialchars($error); ?></p>
  <?php endif; ?>

  <?php if (!$cursoActual): ?>
    <p class="alerta">Primero registra un curso en <a href="registrar_curso.php">Registrar curso</a>.</p>
  <?php else: ?>
    <section class="card" style="margin-bottom: 25px;">
      <h3>+ Asignar estudiante a <?php echo htmlspecialchars($cursoActual['nombre']); ?></h3>
      <form action="estudiantes.php" method="POST" class="form" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;">
<?php echo campoCsrf(); ?>
        <input type="hidden" name="accion" value="asignar">
        <input type="hidden" name="curso_id" value="<?php echo $cursoId; ?>">
        <div class="form-group" style="flex: 1 1 300px; margin-bottom: 0;">
          <label for="correo">Correo institucional del estudiante</label>
          <input class="input-control" type="email" id="correo" name="correo" required placeholder="estudiante@uns.edu.pe">
        </div>
        <button type="submit" class="btn">Asignar</button>
      </form>
    </section>

    <h3>Estudiantes asignados (<?php echo count($estudiantes); ?>)</h3>
    <?php if (empty($estudiantes)): ?>
      <p class="alerta">Este curso todavía no tiene estudiantes asignados.</p>
    <?php else: ?>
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
            <?php foreach ($estudiantes as $e): ?>
              <tr>
                <td><?php echo htmlspecialchars($e['nombre']); ?></td>
                <td><?php echo htmlspecialchars($e['correo']); ?></td>
                <td><?php echo htmlspecialchars($e['asignado_en']); ?></td>
                <td><?php echo (int)$e['intentos']; ?></td>
                <td><?php echo $e['ultima_nota'] !== null ? htmlspecialchars($e['ultima_nota']) : '—'; ?></td>
                <td><?php echo $e['mejor_nota'] !== null ? htmlspecialchars($e['mejor_nota']) : '—'; ?></td>
                <td>
                  <form method="POST" action="estudiantes.php" style="display:inline"
                        onsubmit="return confirm('¿Retirar a este estudiante del curso?');">
<?php echo campoCsrf(); ?>
                    <input type="hidden" name="accion" value="retirar">
                    <input type="hidden" name="curso_id" value="<?php echo $cursoId; ?>">
                    <input type="hidden" name="estudiante_id" value="<?php echo (int)$e['id']; ?>">
                    <button type="submit" class="btn btn-sm" style="background:#c0392b;">Retirar</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <p style="margin-top: 25px;"><a href="dashboard.php">&laquo; Volver a mi panel</a></p>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
