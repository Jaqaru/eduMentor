<?php
/**
 * EduMentor RAG - Gestión de usuarios (solo administrador)
 * Crear cuentas de docentes y estudiantes, editar sus datos,
 * restablecer contraseñas y activar o desactivar cuentas.
 * Las cuentas no se borran, para conservar cursos, consultas y notas.
 */
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/datos.php';

protegerPagina('admin');

$usuario = obtenerUsuarioActual();
$filtroRol = $_GET['rol'] ?? '';
$mensajeExito = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id     = (int)($_POST['usuario_id'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim(strtolower($_POST['correo'] ?? ''));
    $clave  = $_POST['clave'] ?? '';

    if ($accion === 'crear') {
        $rol = $_POST['rol'] ?? '';
        if ($nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || !in_array($rol, ['docente', 'estudiante'], true)) {
            $error = 'Completa el nombre, un correo válido y el rol (docente o estudiante).';
        } elseif (mb_strlen($clave) < 6) {
            $error = 'La contraseña inicial debe tener al menos 6 caracteres.';
        } elseif (existeCorreo($correo)) {
            $error = 'Ya existe una cuenta con ese correo.';
        } else {
            registrarUsuario($nombre, $correo, $clave, $rol);
            $mensajeExito = "Cuenta de {$nombre} creada correctamente.";
        }

    } elseif ($accion === 'editar') {
        if (!obtenerUsuarioPorId($id)) {
            $error = 'No se encontró el usuario.';
        } elseif ($nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error = 'Completa el nombre y un correo válido.';
        } elseif (existeCorreo($correo, $id)) {
            $error = 'Ya existe otra cuenta con ese correo.';
        } else {
            actualizarUsuario($id, $nombre, $correo);
            if ($id === (int)$usuario['id']) {
                $_SESSION['usuario']['nombre'] = $nombre;
                $_SESSION['usuario']['correo'] = $correo;
            }
            $mensajeExito = 'Datos del usuario actualizados.';
        }

    } elseif ($accion === 'clave') {
        if (!obtenerUsuarioPorId($id)) {
            $error = 'No se encontró el usuario.';
        } elseif (mb_strlen($clave) < 6) {
            $error = 'La nueva contraseña debe tener al menos 6 caracteres.';
        } else {
            actualizarClaveUsuario($id, password_hash($clave, PASSWORD_BCRYPT));
            $mensajeExito = 'Contraseña restablecida.';
        }

    } elseif ($accion === 'estado') {
        $u = obtenerUsuarioPorId($id);
        if (!$u) {
            $error = 'No se encontró el usuario.';
        } elseif ($id === (int)$usuario['id']) {
            $error = 'No puedes desactivar tu propia cuenta.';
        } else {
            $activar = (int)$u['activo'] !== 1;
            cambiarEstadoUsuario($id, $activar);
            $mensajeExito = $activar ? 'Cuenta activada.' : 'Cuenta desactivada: ya no podrá iniciar sesión.';
        }
    }
}

$usuarios = obtenerUsuarios($filtroRol);
$editar = isset($_GET['editar']) ? obtenerUsuarioPorId((int)$_GET['editar']) : null;
$etiquetasRol = ['docente' => 'Docente', 'estudiante' => 'Estudiante', 'admin' => 'Administrador'];

$tituloPagina = "Gestión de usuarios";
require_once __DIR__ . '/includes/header.php';
?>
<main class="container">
  <div class="acciones-top">
    <div>
      <h2>Gestión de Usuarios</h2>
      <p class="intro">Crea cuentas de docentes y estudiantes, actualiza sus datos y activa o desactiva su acceso. Las cuentas no se eliminan para conservar su historial.</p>
    </div>
    <div>
      <form method="GET" action="usuarios.php" style="display: flex; gap: 8px; align-items: center;">
        <label for="rol" style="font-weight: 600;">Rol:</label>
        <select name="rol" id="rol" class="input-control" style="width: auto;" onchange="this.form.submit()">
          <option value="">Todos</option>
          <?php foreach ($etiquetasRol as $valor => $etiqueta): ?>
            <option value="<?php echo $valor; ?>" <?php echo $filtroRol === $valor ? 'selected' : ''; ?>><?php echo $etiqueta; ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
  </div>

  <?php if ($mensajeExito !== ''): ?>
    <div class="alerta-exito"><?php echo htmlspecialchars($mensajeExito); ?></div>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <p class="alerta"><?php echo htmlspecialchars($error); ?></p>
  <?php endif; ?>

  <?php if ($editar): ?>
    <!-- Edición de un usuario -->
    <section class="card" style="margin-bottom: 25px; border-left: 5px solid var(--azul);">
      <h3>Editar usuario (<?php echo $etiquetasRol[$editar['rol']]; ?>)</h3>
      <form action="usuarios.php" method="POST" class="form">
        <?php echo campoCsrf(); ?>
        <input type="hidden" name="accion" value="editar">
        <input type="hidden" name="usuario_id" value="<?php echo (int)$editar['id']; ?>">
        <div class="grid" style="margin-bottom: 0;">
          <div class="form-group" style="flex: 1 1 250px;">
            <label for="nombre_e">Nombre completo</label>
            <input class="input-control" type="text" id="nombre_e" name="nombre" required maxlength="100" value="<?php echo htmlspecialchars($editar['nombre']); ?>">
          </div>
          <div class="form-group" style="flex: 1 1 250px;">
            <label for="correo_e">Correo institucional</label>
            <input class="input-control" type="email" id="correo_e" name="correo" required maxlength="100" value="<?php echo htmlspecialchars($editar['correo']); ?>">
          </div>
        </div>
        <button type="submit" class="btn">Guardar datos</button>
      </form>

      <form action="usuarios.php" method="POST" class="form" style="margin-top: 15px;">
        <?php echo campoCsrf(); ?>
        <input type="hidden" name="accion" value="clave">
        <input type="hidden" name="usuario_id" value="<?php echo (int)$editar['id']; ?>">
        <div class="form-group">
          <label for="clave_e">Restablecer contraseña (mínimo 6 caracteres)</label>
          <input class="input-control" type="password" id="clave_e" name="clave" required minlength="6" autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-sec">Restablecer contraseña</button>
        <a href="usuarios.php" class="btn btn-sec">Cancelar</a>
      </form>
    </section>
  <?php else: ?>
    <!-- Creación de un usuario -->
    <section class="card" style="margin-bottom: 25px;">
      <h3>+ Crear cuenta</h3>
      <form action="usuarios.php" method="POST" class="form">
        <?php echo campoCsrf(); ?>
        <input type="hidden" name="accion" value="crear">
        <div class="grid" style="margin-bottom: 0;">
          <div class="form-group" style="flex: 1 1 220px;">
            <label for="nombre">Nombre completo</label>
            <input class="input-control" type="text" id="nombre" name="nombre" required maxlength="100">
          </div>
          <div class="form-group" style="flex: 1 1 220px;">
            <label for="correo">Correo institucional</label>
            <input class="input-control" type="email" id="correo" name="correo" required maxlength="100" placeholder="nombre@uns.edu.pe">
          </div>
          <div class="form-group" style="flex: 1 1 150px;">
            <label for="rol_n">Rol</label>
            <select class="input-control" id="rol_n" name="rol" required>
              <option value="estudiante">Estudiante</option>
              <option value="docente">Docente</option>
            </select>
          </div>
          <div class="form-group" style="flex: 1 1 180px;">
            <label for="clave">Contraseña inicial</label>
            <input class="input-control" type="password" id="clave" name="clave" required minlength="6" autocomplete="new-password">
          </div>
        </div>
        <button type="submit" class="btn">Crear cuenta</button>
      </form>
    </section>
  <?php endif; ?>

  <h3>Usuarios registrados (<?php echo count($usuarios); ?>)</h3>
  <div class="tabla-responsive">
    <table class="tabla">
      <thead>
        <tr>
          <th>Nombre</th>
          <th>Correo</th>
          <th>Rol</th>
          <th>Cursos</th>
          <th>Estado</th>
          <th>Acción</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($usuarios as $u): ?>
          <tr>
            <td><?php echo htmlspecialchars($u['nombre']); ?></td>
            <td><?php echo htmlspecialchars($u['correo']); ?></td>
            <td><?php echo $etiquetasRol[$u['rol']]; ?></td>
            <td><?php echo $u['rol'] === 'admin' ? '—' : (int)$u['num_cursos']; ?></td>
            <td>
              <?php if ((int)$u['activo'] === 1): ?>
                <span class="badge badge-verde">Activa</span>
              <?php else: ?>
                <span class="badge badge-rojo">Desactivada</span>
              <?php endif; ?>
            </td>
            <td>
              <a href="usuarios.php?editar=<?php echo (int)$u['id']; ?>" class="btn btn-sec btn-sm">Editar</a>
              <?php if ((int)$u['id'] !== (int)$usuario['id']): ?>
                <form method="POST" action="usuarios.php<?php echo $filtroRol !== '' ? '?rol=' . urlencode($filtroRol) : ''; ?>" style="display:inline"
                      onsubmit="return confirm('¿Cambiar el estado de esta cuenta?');">
                  <?php echo campoCsrf(); ?>
                  <input type="hidden" name="accion" value="estado">
                  <input type="hidden" name="usuario_id" value="<?php echo (int)$u['id']; ?>">
                  <?php if ((int)$u['activo'] === 1): ?>
                    <button type="submit" class="btn btn-sm" style="background:#c0392b;">Desactivar</button>
                  <?php else: ?>
                    <button type="submit" class="btn btn-sm">Activar</button>
                  <?php endif; ?>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <p style="margin-top: 25px;"><a href="dashboard.php">&laquo; Volver a mi panel</a></p>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
