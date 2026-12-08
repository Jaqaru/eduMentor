<?php
/**
 * EduMentor RAG - Inicio de Sesión
 * Aplicaciones Distribuidas I - Grupo 03
 */
require_once __DIR__ . '/backend/auth.php';

// Si ya tiene sesión activa, redirigir al panel
if (estaAutenticado()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$exito = '';

if (isset($_GET['error']) && $_GET['error'] === 'requiere_login') {
    $error = 'Debes iniciar sesión para acceder a ese módulo.';
}

// Detección de petición API / AJAX que espera JSON
$esPeticionJson = (isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
               || (isset($_SERVER['CONTENT_TYPE']) && stripos($_SERVER['CONTENT_TYPE'], 'application/json') !== false)
               || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
               || isset($_GET['json'])
               || (isset($_POST['format']) && $_POST['format'] === 'json');

// Procesar formulario o petición POST de login
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = '';
    $clave  = '';

    // Si viene en payload JSON crudo (ej. fetch con JSON.stringify)
    if ($esPeticionJson && empty($_POST)) {
        $inputJson = json_decode(file_get_contents('php://input'), true);
        if (is_array($inputJson)) {
            $correo = isset($inputJson['correo']) ? trim($inputJson['correo']) : '';
            $clave  = isset($inputJson['clave']) ? trim($inputJson['clave']) : '';
        }
    } else {
        $correo = isset($_POST['correo']) ? trim($_POST['correo']) : '';
        $clave  = isset($_POST['clave']) ? trim($_POST['clave']) : '';
    }

    if (empty($correo) || empty($clave)) {
        $error = 'Por favor ingresa tu correo y contraseña.';
        if ($esPeticionJson) {
            header('Content-Type: application/json; charset=UTF-8');
            http_response_code(400);
            echo json_encode([
                'status'  => 'error',
                'mensaje' => $error
            ]);
            exit;
        }
    } else {
        if (iniciarSesion($correo, $clave)) {
            if ($esPeticionJson) {
                header('Content-Type: application/json; charset=UTF-8');
                $u = obtenerUsuarioActual();
                // Seguridad: solo devolver id, nombre, correo y rol (NUNCA la contraseña)
                echo json_encode([
                    'status'  => 'ok',
                    'usuario' => [
                        'id'     => (int)$u['id'],
                        'nombre' => $u['nombre'],
                        'correo' => $u['correo'],
                        'rol'    => $u['rol']
                    ]
                ]);
                exit;
            } else {
                header('Location: dashboard.php');
                exit;
            }
        } else {
            $error = 'Correo o contraseña incorrectos. Revisa los datos e inténtalo de nuevo.';
            if ($esPeticionJson) {
                header('Content-Type: application/json; charset=UTF-8');
                http_response_code(401);
                echo json_encode([
                    'status'  => 'error',
                    'mensaje' => $error
                ]);
                exit;
            }
        }
    }
}

$tituloPagina = "Ingresar";
require_once __DIR__ . '/includes/header.php';
?>
<main class="ingreso">
  <div class="ingreso-arte">
    <!-- Ilustración: separata con un pasaje resaltado y una pregunta -->
    <svg viewBox="0 0 320 220" width="320" aria-hidden="true">
      <rect x="40" y="26" width="170" height="186" rx="6" fill="#E5EDF5"/>
      <rect x="56" y="12" width="170" height="186" rx="6" fill="#fff" stroke="#16324F" stroke-width="2.5"/>
      <path d="M78 44h126M78 62h126M78 80h96" stroke="#C8D5E2" stroke-width="5" stroke-linecap="round"/>
      <path d="M78 110h126" stroke="#FFD84D" stroke-width="14" stroke-linecap="round"/>
      <path d="M78 110h126" stroke="#16324F" stroke-opacity=".35" stroke-width="4" stroke-linecap="round"/>
      <path d="M78 140h126M78 158h80" stroke="#C8D5E2" stroke-width="5" stroke-linecap="round"/>
      <path d="M214 110h30" stroke="#1F7A6C" stroke-width="2.5" stroke-dasharray="4 5"/>
      <rect x="244" y="82" width="64" height="56" rx="12" fill="#1F7A6C"/>
      <path d="M266 99a10 10 0 1 1 14 9.2c-2.6 1.2-4 3-4 6M276 125h0" stroke="#fff" stroke-width="4" stroke-linecap="round" fill="none"/>
    </svg>
    <h1>Ingresa y sigue estudiando con tu material.</h1>
    <p>Usa tu correo institucional. Si no tienes cuenta, solicítala al administrador de la plataforma.</p>
  </div>

  <section class="card">
    <h2>Ingresar</h2>
    <p class="intro">Accede a tus cursos, al asistente y a tus evaluaciones.</p>

    <?php if (!empty($error)): ?>
      <p class="alerta"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <form action="login.php" method="POST" class="form" id="loginForm">
      <div class="form-group">
        <label for="correo">Correo institucional</label>
        <input class="input-control" type="email" id="correo" name="correo" required autocomplete="username" placeholder="nombre@uns.edu.pe">
      </div>

      <div class="form-group">
        <label for="clave">Contraseña</label>
        <input class="input-control" type="password" id="clave" name="clave" required minlength="6" autocomplete="current-password" placeholder="••••••••">
        <label class="check"><input type="checkbox" id="verClave"> Mostrar contraseña</label>
      </div>

      <button type="submit" class="btn-submit">Ingresar</button>
    </form>
  </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
