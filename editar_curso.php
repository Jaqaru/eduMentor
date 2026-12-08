<?php
/**
 * EduMentor RAG - Edición de un curso (solo su docente)
 */
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/datos.php';

protegerPagina('docente');

$usuario = obtenerUsuarioActual();
$cursoId = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));

if (!puedeAccederCurso($usuario, $cursoId)) {
    header('Location: cursos.php');
    exit;
}

$curso = obtenerCursoPorId($cursoId);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo      = trim($_POST['codigo'] ?? '');
    $nombre      = trim($_POST['curso'] ?? '');
    $ciclo       = (int)($_POST['ciclo'] ?? 0);
    $descripcion = trim($_POST['descripcion'] ?? '');

    if ($codigo === '' || $nombre === '' || $ciclo < 1 || $ciclo > 10 || $descripcion === '') {
        $error = 'Por favor completa todos los campos del formulario.';
    } elseif (!preg_match('/^[0-9]{5,6}$/', $codigo)) {
        $error = 'El código del curso debe tener entre 5 y 6 dígitos numéricos.';
    } else {
        $error = actualizarCurso($cursoId, $usuario['id'], $codigo, $nombre, $ciclo, $descripcion);
        if ($error === '') {
            header('Location: cursos.php?mensaje=' . urlencode("Curso '{$nombre}' actualizado correctamente."));
            exit;
        }
    }
    // Si hay error, el formulario conserva lo que escribió el docente
    $curso = array_merge($curso, ['codigo' => $codigo, 'nombre' => $nombre, 'ciclo' => $ciclo, 'descripcion' => $descripcion]);
}

$tituloPagina = "Editar Curso";
require_once __DIR__ . '/includes/header.php';
?>
<main class="container estrecho">
  <section class="card">
    <h2>Editar Curso</h2>
    <p class="intro">Modifica los datos de la asignatura. Los materiales, preguntas y estudiantes asignados se mantienen.</p>

    <?php if ($error !== ''): ?>
      <p class="alerta"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <form action="editar_curso.php" method="POST" class="form">
      <?php echo campoCsrf(); ?>
      <input type="hidden" name="id" value="<?php echo $cursoId; ?>">

      <div class="form-group">
        <label for="curso">Nombre del curso</label>
        <input class="input-control" type="text" id="curso" name="curso" required maxlength="120" value="<?php echo htmlspecialchars($curso['nombre']); ?>">
      </div>

      <div class="form-group">
        <label for="codigo">Código del curso (5 o 6 dígitos numéricos)</label>
        <input class="input-control" type="text" id="codigo" name="codigo" required pattern="[0-9]{5,6}" value="<?php echo htmlspecialchars($curso['codigo']); ?>">
      </div>

      <div class="form-group">
        <label for="ciclo">Ciclo académico</label>
        <select class="input-control" id="ciclo" name="ciclo" required>
          <?php for ($i = 1; $i <= 10; $i++): ?>
            <option value="<?php echo $i; ?>" <?php echo ((int)$curso['ciclo'] === $i) ? 'selected' : ''; ?>>Ciclo <?php echo $i; ?></option>
          <?php endfor; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="descripcion">Descripción y sumilla del curso</label>
        <textarea class="input-control" id="descripcion" name="descripcion" rows="4" maxlength="300" required><?php echo htmlspecialchars((string)$curso['descripcion']); ?></textarea>
      </div>

      <button type="submit" class="btn-submit">Guardar cambios</button>
    </form>

    <p style="margin-top: 15px;"><a href="cursos.php">&laquo; Volver al listado de cursos</a></p>
  </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
