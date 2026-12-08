<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/datos.php';

protegerPagina(['docente', 'estudiante']);

const UNIDADES = ['Unidad 1', 'Unidad 2', 'Unidad 3'];
const TIPOS_MATERIAL = [
    'Separata'     => 'Separata de teoría',
    'Diapositivas' => 'Diapositivas de clase',
    'Guía'         => 'Guía de laboratorio / taller',
    'Artículo'     => 'Artículo científico',
    'Reglamento'   => 'Reglamento o sílabo',
];

$usuario = obtenerUsuarioActual();
$cursos = obtenerCursosDeUsuario($usuario);
$cursoIds = idsCursos($cursos);
$cursoFiltroId = isset($_GET['curso_id']) ? (int)$_GET['curso_id'] : 0;

$mensajeExito = '';
$error = '';

// Eliminar material (solo docente del curso). Es una eliminación lógica.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && esDocente() && ($_POST['accion'] ?? '') === 'eliminar') {
    if (eliminarMaterial((int)($_POST['material_id'] ?? 0), $cursoIds)) {
        $mensajeExito = 'Material retirado. Ya no se usará en el asistente, pero se conserva para el historial de consultas.';
    } else {
        $error = 'No se encontró el material o no pertenece a tus cursos.';
    }
// Modificar los datos de un material (solo docente del curso)
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && esDocente() && ($_POST['accion'] ?? '') === 'editar') {
    $titulo = trim($_POST['titulo'] ?? '');
    $unidad = trim($_POST['unidad'] ?? '');
    $tipo   = trim($_POST['tipo'] ?? '');
    if ($titulo === '' || !in_array($unidad, UNIDADES, true) || !in_array($tipo, array_keys(TIPOS_MATERIAL), true)) {
        $error = 'Completa el título y elige una unidad y un tipo válidos.';
    } elseif (actualizarMaterial((int)($_POST['material_id'] ?? 0), $cursoIds, $titulo, $unidad, $tipo)) {
        $mensajeExito = "Material '{$titulo}' actualizado correctamente.";
    } else {
        $error = 'No se encontró el material o no pertenece a tus cursos.';
    }
// Carga de documento por parte del docente
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && esDocente()) {
    $curso_id = (int)($_POST['curso_id'] ?? 0);
    $titulo   = trim($_POST['titulo'] ?? '');
    $tipo     = trim($_POST['tipo'] ?? 'Separata');
    $unidad   = trim($_POST['unidad'] ?? 'Unidad 1');
    $contenido = trim($_POST['contenido'] ?? '');

    if ($curso_id <= 0 || $titulo === '' || $contenido === '') {
        $error = 'Selecciona un curso, escribe el título y pega el contenido textual del documento.';
    } elseif (!in_array($unidad, UNIDADES, true) || !in_array($tipo, array_keys(TIPOS_MATERIAL), true)) {
        $error = 'Selecciona una unidad (1, 2 o 3) y un tipo de material válidos.';
    } elseif (!in_array($curso_id, $cursoIds, true)) {
        $error = 'Solo puedes cargar material en los cursos que dictas.';
    } elseif (empty($_FILES['archivo']['name'])) {
        $error = 'Selecciona un archivo PDF o DOCX.';
    } elseif ($_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
        $error = 'No se pudo subir el archivo (código ' . (int)$_FILES['archivo']['error'] . ').';
    } else {
        $ext = strtolower(pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['archivo']['tmp_name']);
        // Se valida la extensión y también el tipo real del contenido
        $mimesOk = [
            'pdf'  => ['application/pdf'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        ];
        if (!isset($mimesOk[$ext]) || !in_array($mime, $mimesOk[$ext], true)) {
            $error = 'Solo se permiten archivos PDF o DOCX.';
        } elseif ($_FILES['archivo']['size'] > 10 * 1024 * 1024) {
            $error = 'El archivo supera los 10 MB.';
        } else {
            $original = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($_FILES['archivo']['name']));
            $archivoNombre = uniqid() . '_' . $original;
            if (!move_uploaded_file($_FILES['archivo']['tmp_name'], __DIR__ . '/uploads/' . $archivoNombre)) {
                $error = 'No se pudo guardar el archivo en el servidor.';
            } else {
                guardarMaterial($curso_id, $titulo, $unidad, $tipo, $archivoNombre, $contenido);
                $mensajeExito = "Documento '{$titulo}' registrado y dividido en fragmentos.";
            }
        }
    }
}

$materiales = obtenerMateriales($cursoIds, $cursoFiltroId);

// Material en edición (?editar=id)
$materialEditar = null;
if (esDocente() && isset($_GET['editar'])) {
    $m = obtenerMaterialPorId((int)$_GET['editar']);
    if ($m && $m['eliminado_en'] === null && in_array((int)$m['curso_id'], $cursoIds, true)) {
        $materialEditar = $m;
    }
}

$tituloPagina = "Material Académico";
require_once __DIR__ . '/includes/header.php';
?>
<main class="container">
  <div class="acciones-top">
    <div>
      <h2>Material Académico Autorizado</h2>
      <p class="intro">Documentos (separatas, diapositivas y guías) que el docente registra como base de conocimiento del asistente.</p>
    </div>
    <div>
      <form method="GET" action="materiales.php" style="display: flex; gap: 8px; align-items: center;">
        <label for="filtroCurso" style="font-weight: 600; font-size: 0.9rem;">Filtrar curso:</label>
        <select name="curso_id" id="filtroCurso" class="input-control" style="width: auto;" onchange="this.form.submit()">
          <option value="0">Todos los cursos</option>
          <?php foreach ($cursos as $c): ?>
            <option value="<?php echo $c['id']; ?>" <?php echo ($cursoFiltroId === (int)$c['id']) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($c['nombre']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
  </div>

  <?php if (!empty($mensajeExito)): ?>
    <div class="alerta-exito"><?php echo htmlspecialchars($mensajeExito); ?></div>
  <?php endif; ?>

  <?php if (!empty($error)): ?>
    <p class="alerta"><?php echo htmlspecialchars($error); ?></p>
  <?php endif; ?>

  <?php if ($materialEditar): ?>
    <!-- Formulario para modificar los datos de un material -->
    <section class="card" style="margin-bottom: 30px; border-left: 5px solid var(--azul);">
      <h3>Editar material</h3>
      <form action="materiales.php?curso_id=<?php echo (int)$materialEditar['curso_id']; ?>" method="POST" class="form">
        <?php echo campoCsrf(); ?>
        <input type="hidden" name="accion" value="editar">
        <input type="hidden" name="material_id" value="<?php echo (int)$materialEditar['id']; ?>">
        <div class="form-group">
          <label for="titulo_edit">Título descriptivo del documento</label>
          <input class="input-control" type="text" id="titulo_edit" name="titulo" required maxlength="150" value="<?php echo htmlspecialchars($materialEditar['titulo']); ?>">
        </div>
        <div class="grid" style="margin-bottom: 0;">
          <div class="form-group" style="flex: 1 1 250px;">
            <label for="tipo_edit">Tipo de material</label>
            <select name="tipo" id="tipo_edit" class="input-control" required>
              <?php foreach (TIPOS_MATERIAL as $valor => $etiqueta): ?>
                <option value="<?php echo htmlspecialchars($valor); ?>" <?php echo $materialEditar['tipo'] === $valor ? 'selected' : ''; ?>><?php echo htmlspecialchars($etiqueta); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group" style="flex: 1 1 200px;">
            <label for="unidad_edit">Unidad académica</label>
            <select name="unidad" id="unidad_edit" class="input-control" required>
              <?php foreach (UNIDADES as $u): ?>
                <option value="<?php echo $u; ?>" <?php echo $materialEditar['unidad'] === $u ? 'selected' : ''; ?>><?php echo $u; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <button type="submit" class="btn">Guardar cambios</button>
        <a href="materiales.php?curso_id=<?php echo (int)$materialEditar['curso_id']; ?>" class="btn btn-sec">Cancelar</a>
      </form>
    </section>
  <?php endif; ?>

  <?php if (esDocente()): ?>
    <!-- Formulario para cargar y procesar documentos (Solo Docente) -->
    <section class="card" style="margin-bottom: 30px;">
      <h3>+ Cargar y Procesar Nuevo Material de Estudio</h3>
      <p class="nota-info"><strong>ℹ Nota del prototipo (Hito 1):</strong> la extracción automática del texto de archivos PDF y DOCX todavía no está implementada. Por ahora el contenido se pega manualmente y cada párrafo se guarda como un fragmento numerado.</p>
      
      <form action="materiales.php" method="POST" class="form" enctype="multipart/form-data">
<?php echo campoCsrf(); ?>
        <div class="grid" style="margin-bottom: 0;">
          <div class="form-group" style="flex: 1 1 250px;">
            <label for="curso_id">Curso de destino</label>
            <select name="curso_id" id="curso_id" class="input-control" required>
              <option value="">-- Seleccionar curso --</option>
              <?php foreach ($cursos as $c): ?>
                <option value="<?php echo $c['id']; ?>" <?php echo ($cursoFiltroId === (int)$c['id']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($c['nombre']); ?> (Ciclo <?php echo $c['ciclo']; ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group" style="flex: 1 1 250px;">
            <label for="tipo">Tipo de material</label>
            <select name="tipo" id="tipo" class="input-control" required>
              <?php foreach (TIPOS_MATERIAL as $valor => $etiqueta): ?>
                <option value="<?php echo htmlspecialchars($valor); ?>"><?php echo htmlspecialchars($etiqueta); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group" style="flex: 1 1 200px;">
            <label for="unidad">Unidad académica</label>
            <select name="unidad" id="unidad" class="input-control" required>
              <?php foreach (UNIDADES as $u): ?>
                <option value="<?php echo $u; ?>"><?php echo $u; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label for="titulo">Título descriptivo del documento</label>
          <input class="input-control" type="text" id="titulo" name="titulo" required placeholder="Ej. Separata Unidad 3: Servicios Web y Arquitectura REST">
        </div>

        <div class="form-group">
          <label for="archivo">Archivo del documento (PDF o DOCX, máximo 10 MB)</label>
          <input class="input-control" type="file" id="archivo" name="archivo" accept=".pdf,.docx" required>
        </div>

        <div class="form-group">
          <label for="contenido">Contenido textual del documento (ingreso manual)</label>
          <textarea class="input-control" id="contenido" name="contenido" rows="4" required placeholder="Pega aquí el texto del documento. Separa los párrafos con una línea en blanco: cada párrafo será un fragmento."></textarea>
          <small style="color: #666;">El número de cada fragmento es correlativo y aún no corresponde a la página real del archivo.</small>
        </div>

        <button type="submit" class="btn">Registrar material</button>
      </form>
    </section>
  <?php endif; ?>

  <!-- Listado de materiales -->
  <h3>Documentos autorizados registrados (<?php echo count($materiales); ?>)</h3>
  <?php if (empty($materiales)): ?>
    <p class="alerta">No hay documentos registrados para este filtro. <?php echo esDocente() ? 'Utiliza el formulario superior para cargar el primer material.' : 'Tu docente aún no ha cargado separatas.'; ?></p>
  <?php else: ?>
    <div class="tabla-responsive">
      <table class="tabla">
        <thead>
          <tr>
            <th>Documento / Título</th>
            <th>Curso</th>
            <th>Tipo</th>
            <th>Unidad</th>
            <th>Archivo</th>
            <th>Base RAG</th>
            <th>Acción</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($materiales as $m): ?>
            <tr>
              <td><strong><?php echo htmlspecialchars($m['titulo']); ?></strong></td>
              <td><?php echo htmlspecialchars($m['curso_nombre']); ?></td>
              <td><span class="badge badge-azul"><?php echo htmlspecialchars($m['tipo']); ?></span></td>
              <td><span class="badge badge-verde"><?php echo htmlspecialchars($m['unidad']); ?></span></td>
              <td>
                <?php if (is_file(__DIR__ . '/uploads/' . basename($m['archivo']))): ?>
                  <a href="archivo.php?id=<?php echo (int)$m['id']; ?>" target="_blank">Ver archivo</a>
                <?php else: ?>
                  <code><?php echo htmlspecialchars($m['archivo']); ?></code> <small>(sin archivo)</small>
                <?php endif; ?>
              </td>
              <td><span class="badge badge-verde"><?php echo (int)$m['num_fragmentos']; ?> fragmentos</span></td>
              <td>
                <button type="button" class="btn btn-sec btn-sm" data-id="<?php echo (int)$m['id']; ?>" data-titulo="<?php echo htmlspecialchars($m['titulo']); ?>" onclick="verFragmentos(this.dataset.id, this.dataset.titulo)">
                  Ver fragmentos
                </button>
                <?php if (esDocente()): ?>
                  <a href="materiales.php?curso_id=<?php echo (int)$m['curso_id']; ?>&amp;editar=<?php echo (int)$m['id']; ?>" class="btn btn-sec btn-sm">Editar</a>
                  <form method="POST" action="materiales.php" style="display:inline"
                        onsubmit="return confirm('¿Retirar este material? Dejará de usarse en el asistente.');">
<?php echo campoCsrf(); ?>
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="material_id" value="<?php echo $m['id']; ?>">
                    <button type="submit" class="btn btn-sm" style="background:#c0392b;">Retirar</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <!-- Modal / Contenedor para ver fragmentos procesados -->
  <div id="modalFragmentos" class="card" style="display: none; margin-top: 25px; border-left: 5px solid var(--azul);">
    <div style="display: flex; justify-content: space-between; align-items: center;">
      <h3 id="modalTitulo">Fragmentos procesados</h3>
      <button type="button" class="btn btn-sec btn-sm" onclick="document.getElementById('modalFragmentos').style.display='none'">Cerrar</button>
    </div>
    <p style="font-size: 0.9rem; color: #555;">Estos son los fragmentos de texto indexados que el asistente RAG consulta para responder las preguntas de los estudiantes.</p>
    <div id="modalContenido" style="margin-top: 15px;"></div>
  </div>

  <p style="margin-top: 20px;"><a href="dashboard.php">&laquo; Volver a mi panel</a></p>
</main>

<script>
function verFragmentos(materialId, titulo) {
  const modal = document.getElementById('modalFragmentos');
  const modalTitulo = document.getElementById('modalTitulo');
  const modalContenido = document.getElementById('modalContenido');
  
  modalTitulo.textContent = 'Fragmentos de: ' + titulo;
  modalContenido.innerHTML = '<p>Cargando fragmentos indexados...</p>';
  modal.style.display = 'block';
  modal.scrollIntoView({ behavior: 'smooth' });

  fetch('backend/api.php?action=fragmentos&material_id=' + materialId)
    .then(res => res.json())
    .then(data => {
      modalContenido.innerHTML = '';
      if (data.fragmentos && data.fragmentos.length > 0) {
        data.fragmentos.forEach((f, idx) => {
          const box = document.createElement('div');
          box.className = 'fuente-box';
          box.style.marginBottom = '12px';
          const cab = document.createElement('strong');
          cab.textContent = 'Fragmento #' + (idx + 1);
          const texto = document.createElement('span');
          texto.className = 'fuente-texto';
          texto.textContent = f.texto;
          box.append(cab, texto);
          modalContenido.appendChild(box);
        });
      } else {
        modalContenido.innerHTML = '<p class="nota">Este documento no tiene fragmentos de texto asociados.</p>';
      }
    })
    .catch(err => {
      modalContenido.innerHTML = '<p class="alerta">Error al recuperar los fragmentos del documento.</p>';
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
