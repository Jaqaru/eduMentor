<?php
/**
 * EduMentor RAG - API JSON (Backend PHP)
 * Consultas al asistente, valoraciones y visualización de fragmentos.
 * Cada acción valida en el servidor la sesión, el rol y el acceso al curso.
 */

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/datos.php';

function responder($datos, $codigo = 200) {
    http_response_code($codigo);
    echo json_encode($datos);
    exit;
}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

// 0. Inicio de sesión
if ($action === 'login') {
    $correo = trim($_POST['correo'] ?? '');
    $clave  = $_POST['clave'] ?? '';
    if ($correo === '' || $clave === '') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (is_array($input)) {
            $correo = trim($input['correo'] ?? '');
            $clave  = $input['clave'] ?? '';
        }
    }
    if ($correo === '' || $clave === '') {
        responder(['status' => 'error', 'mensaje' => 'Por favor ingresa tu correo y contraseña.'], 400);
    }
    if (iniciarSesion($correo, $clave)) {
        responder(['status' => 'ok', 'usuario' => obtenerUsuarioActual()]);
    }
    responder(['status' => 'error', 'mensaje' => 'Correo o contraseña incorrectos.'], 401);
}

// Las demás acciones requieren sesión
if (!estaAutenticado()) {
    responder(['error' => 'Debes iniciar sesión.'], 401);
}
$usuario = obtenerUsuarioActual();
$actual = obtenerUsuarioPorId($usuario['id']);
if (!$actual || (int)$actual['activo'] !== 1) {
    cerrarSesion();
    responder(['error' => 'Tu cuenta está desactivada.'], 403);
}

// Las acciones que modifican datos exigen el token CSRF de la sesión
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrfValido()) {
    responder(['error' => 'Token de seguridad inválido. Recarga la página.'], 419);
}

// 1. Consulta al asistente (solo estudiantes, solo cursos asignados)
if ($action === 'preguntar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!esEstudiante()) {
        responder(['error' => 'Solo los estudiantes pueden consultar al asistente.'], 403);
    }
    $curso_id = (int)($_POST['curso_id'] ?? 0);
    $pregunta = trim($_POST['pregunta'] ?? '');

    if ($curso_id <= 0 || $pregunta === '') {
        responder(['error' => 'Por favor selecciona un curso y escribe tu pregunta.'], 400);
    }
    if (mb_strlen($pregunta) > 300) {
        responder(['error' => 'La pregunta no debe superar los 300 caracteres.'], 400);
    }
    if (!puedeAccederCurso($usuario, $curso_id)) {
        responder(['error' => 'No tienes acceso a este curso.'], 403);
    }

    $inicio = microtime(true);
    $resultado = procesarConsultaRAG($curso_id, $pregunta);
    $tiempoMs = (int)round((microtime(true) - $inicio) * 1000);

    // El estudiante siempre se toma de la sesión, nunca del formulario
    $consultaId = guardarConsulta($usuario['id'], $curso_id, $pregunta, $resultado, $tiempoMs);

    responder([
        'status'      => 'ok',
        'consulta_id' => $consultaId,
        'encontrado'  => $resultado['encontrado'],
        'respuesta'   => $resultado['respuesta'],
        'fuentes'     => array_map(function ($f) {
            return ['documento' => $f['documento'], 'unidad' => $f['unidad'], 'pagina' => $f['pagina'], 'texto' => $f['texto']];
        }, $resultado['fuentes'])
    ]);
}

// 2. Valoración o reporte (solo el estudiante dueño de la consulta)
if ($action === 'valorar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!esEstudiante()) {
        responder(['error' => 'Solo los estudiantes pueden valorar respuestas.'], 403);
    }
    $consulta_id = (int)($_POST['consulta_id'] ?? 0);
    $exito = guardarValoracion($consulta_id, $usuario['id'], $_POST['utilidad'] ?? null, $_POST['reporte'] ?? null);
    responder([
        'status'  => $exito ? 'ok' : 'error',
        'mensaje' => $exito ? 'Valoración registrada con éxito.' : 'No se pudo registrar la valoración.'
    ], $exito ? 200 : 400);
}

// 3. Fragmentos de un material (solo si el usuario tiene acceso a su curso)
if ($action === 'fragmentos') {
    $material = obtenerMaterialPorId((int)($_GET['material_id'] ?? 0));
    if (!$material || $material['eliminado_en'] !== null || !puedeAccederCurso($usuario, $material['curso_id'])) {
        responder(['error' => 'Material no encontrado.'], 404);
    }
    responder(['status' => 'ok', 'fragmentos' => obtenerFragmentosPorMaterial($material['id'])]);
}

responder(['error' => 'Acción no reconocida.'], 400);
