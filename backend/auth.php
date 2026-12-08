<?php
/**
 * EduMentor RAG - Módulo de Autenticación y Control de Sesiones
 * Las contraseñas se guardan con hash (bcrypt) y se validan con password_verify().
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/datos.php';

// ========================= PROTECCIÓN CSRF =========================
// Cada sesión tiene un token aleatorio que todo formulario POST debe enviar.
// Así otra página no puede ejecutar acciones a nombre del usuario.
function tokenCsrf() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campoCsrf() {
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(tokenCsrf()) . '">';
}

function csrfValido() {
    $enviado = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($enviado) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $enviado);
}

function estaAutenticado() {
    return isset($_SESSION['usuario']) && !empty($_SESSION['usuario']);
}

function obtenerUsuarioActual() {
    return estaAutenticado() ? $_SESSION['usuario'] : null;
}

function esDocente() {
    $u = obtenerUsuarioActual();
    return $u && $u['rol'] === 'docente';
}

function esEstudiante() {
    $u = obtenerUsuarioActual();
    return $u && $u['rol'] === 'estudiante';
}

// Inicia sesión consultando la tabla `usuarios` en MySQL con password_verify() y password_hash()
function iniciarSesion($correo, $clave) {
    $correo = trim(strtolower($correo));

    $u = obtenerUsuarioPorCorreo($correo);
    if (!$u) {
        return false;
    }

    // Solo se aceptan contraseñas almacenadas como hash (bcrypt)
    $claveValida = password_verify($clave, $u['clave']);
    if ($claveValida && password_needs_rehash($u['clave'], PASSWORD_BCRYPT)) {
        actualizarClaveUsuario($u['id'], password_hash($clave, PASSWORD_BCRYPT));
    }

    if ($claveValida) {
        session_regenerate_id(true); // evita fijación de sesión
        unset($_SESSION['csrf']);     // nuevo token para la nueva sesión
        // Seguridad: la sesión almacena estrictamente id, nombre, correo y rol (nunca la clave)
        $_SESSION['usuario'] = [
            'id'     => (int)$u['id'],
            'nombre' => $u['nombre'],
            'correo' => $u['correo'],
            'rol'    => $u['rol']
        ];
        return true;
    }

    return false;
}

function cerrarSesion() {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

// Protege una página según el rol requerido
function protegerPagina($rolRequerido = null) {
    if (!estaAutenticado()) {
        header('Location: login.php?error=requiere_login');
        exit;
    }

    if ($rolRequerido !== null) {
        $u = obtenerUsuarioActual();
        if ($u['rol'] !== $rolRequerido) {
            header('Location: dashboard.php?error=acceso_denegado');
            exit;
        }
    }

    // Todo envío POST de una página protegida debe traer el token CSRF
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrfValido()) {
        http_response_code(419);
        exit('La sesión del formulario expiró o no es válida. Vuelve atrás, recarga la página e inténtalo de nuevo.');
    }
}