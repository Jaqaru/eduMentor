<?php
/**
 * EduMentor RAG - Capa de Datos y Lógica de Negocio (Backend PHP + MySQL)
 * Todas las consultas usan PDO con sentencias preparadas (protección contra SQL injection).
 *
 * Versión 2: acceso a cursos según estudiante_curso, eliminación lógica de
 * materiales, alternativas en pregunta_opciones, resumen de evaluación y
 * registro experimental de cada consulta.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../database/conexion.php';

// Configuración actual del asistente (línea base por palabras clave).
// Se guarda en cada consulta para poder reproducir el experimento.
const CONFIG_ASISTENTE = [
    'modalidad'   => 'palabras_clave',
    'modelo'      => null,
    'temperatura' => null,
    'max_tokens'  => null,
    'top_k'       => 1,
    'umbral'      => 0.50,
];

// ========================= USUARIOS =========================
function obtenerUsuarioPorId($id) {
    $st = obtenerConexionBD()->prepare('SELECT id, nombre, correo, rol, activo FROM usuarios WHERE id = ?');
    $st->execute([(int)$id]);
    return $st->fetch() ?: null;
}

// Incluye el hash de la clave: usar solo en el login
function obtenerUsuarioPorCorreo($correo) {
    $st = obtenerConexionBD()->prepare('SELECT id, nombre, correo, clave, rol, activo FROM usuarios WHERE correo = ? LIMIT 1');
    $st->execute([trim(strtolower($correo))]);
    return $st->fetch() ?: null;
}

function actualizarClaveUsuario($id, $hash) {
    $st = obtenerConexionBD()->prepare('UPDATE usuarios SET clave = ? WHERE id = ?');
    return $st->execute([$hash, (int)$id]);
}

// ---------- Gestión de usuarios (rol administrador) ----------

function existeCorreo($correo, $excluirId = 0) {
    $st = obtenerConexionBD()->prepare('SELECT 1 FROM usuarios WHERE correo = ? AND id <> ?');
    $st->execute([trim(strtolower($correo)), (int)$excluirId]);
    return (bool)$st->fetchColumn();
}

// Lista de usuarios con la cantidad de cursos que dictan o en los que están asignados
function obtenerUsuarios($rol = '') {
    $sql = 'SELECT u.id, u.nombre, u.correo, u.rol, u.activo, u.creado_en,
                   CASE u.rol
                     WHEN \'docente\' THEN (SELECT COUNT(*) FROM cursos c WHERE c.docente_id = u.id AND c.eliminado_en IS NULL)
                     WHEN \'estudiante\' THEN (SELECT COUNT(*) FROM estudiante_curso ec WHERE ec.estudiante_id = u.id)
                     ELSE 0 END AS num_cursos
            FROM usuarios u';
    $params = [];
    if (in_array($rol, ['docente', 'estudiante', 'admin'], true)) {
        $sql .= ' WHERE u.rol = ?';
        $params[] = $rol;
    }
    $sql .= ' ORDER BY u.rol, u.nombre';
    $st = obtenerConexionBD()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function contarUsuariosPorRol() {
    $res = ['docente' => 0, 'estudiante' => 0, 'admin' => 0, 'inactivos' => 0];
    foreach (obtenerConexionBD()->query('SELECT rol, activo, COUNT(*) AS n FROM usuarios GROUP BY rol, activo')->fetchAll() as $r) {
        $res[$r['rol']] += (int)$r['n'];
        if ((int)$r['activo'] !== 1) {
            $res['inactivos'] += (int)$r['n'];
        }
    }
    return $res;
}

// Registra un usuario con la contraseña cifrada (bcrypt)
function registrarUsuario($nombre, $correo, $clave, $rol = 'estudiante') {
    $pdo = obtenerConexionBD();
    $hash = password_hash($clave, PASSWORD_BCRYPT);
    $st = $pdo->prepare('INSERT INTO usuarios (nombre, correo, clave, rol) VALUES (?, ?, ?, ?)');
    $st->execute([trim($nombre), trim(strtolower($correo)), $hash, $rol]);
    return (int)$pdo->lastInsertId();
}

// El rol no se modifica: un docente con cursos o un estudiante con consultas
// quedaría con datos incoherentes.
function actualizarUsuario($id, $nombre, $correo) {
    $st = obtenerConexionBD()->prepare('UPDATE usuarios SET nombre = ?, correo = ? WHERE id = ?');
    return $st->execute([trim($nombre), trim(strtolower($correo)), (int)$id]);
}

function cambiarEstadoUsuario($id, $activo) {
    $st = obtenerConexionBD()->prepare('UPDATE usuarios SET activo = ? WHERE id = ?');
    return $st->execute([$activo ? 1 : 0, (int)$id]);
}

// ========================= CURSOS Y ACCESO =========================

// Cursos visibles para el usuario: el docente ve los que dicta y el
// estudiante solo los que tiene asignados en estudiante_curso.
// Incluye la cantidad de materiales activos y de preguntas (JOIN + COUNT).
function obtenerCursosDeUsuario($usuario) {
    if ($usuario['rol'] === 'admin') {
        return [];   // el administrador gestiona usuarios, no cursos
    }
    $sql = 'SELECT c.*,
                   (SELECT COUNT(*) FROM materiales m WHERE m.curso_id = c.id AND m.eliminado_en IS NULL) AS num_materiales,
                   (SELECT COUNT(*) FROM preguntas_banco p WHERE p.curso_id = c.id) AS num_preguntas
            FROM cursos c ';
    if ($usuario['rol'] === 'docente') {
        $sql .= 'WHERE c.docente_id = ? AND c.eliminado_en IS NULL ORDER BY c.id';
    } else {
        $sql .= 'JOIN estudiante_curso ec ON ec.curso_id = c.id
                 WHERE ec.estudiante_id = ? AND c.eliminado_en IS NULL ORDER BY c.id';
    }
    $st = obtenerConexionBD()->prepare($sql);
    $st->execute([(int)$usuario['id']]);
    return $st->fetchAll();
}

function idsCursos($cursos) {
    return array_map('intval', array_column($cursos, 'id'));
}

// Verifica en el servidor que el usuario tenga acceso al curso
function puedeAccederCurso($usuario, $curso_id) {
    $curso_id = (int)$curso_id;
    if ($curso_id <= 0 || !$usuario) {
        return false;
    }
    $pdo = obtenerConexionBD();
    if ($usuario['rol'] === 'docente') {
        $st = $pdo->prepare('SELECT 1 FROM cursos WHERE id = ? AND docente_id = ? AND eliminado_en IS NULL');
    } else {
        $st = $pdo->prepare('SELECT 1 FROM estudiante_curso ec JOIN cursos c ON c.id = ec.curso_id
                             WHERE ec.curso_id = ? AND ec.estudiante_id = ? AND c.eliminado_en IS NULL');
    }
    $st->execute([$curso_id, (int)$usuario['id']]);
    return (bool)$st->fetchColumn();
}

function obtenerCursoPorId($id) {
    $st = obtenerConexionBD()->prepare('SELECT * FROM cursos WHERE id = ?');
    $st->execute([(int)$id]);
    return $st->fetch() ?: null;
}

function existeCodigoCurso($codigo) {
    $st = obtenerConexionBD()->prepare('SELECT 1 FROM cursos WHERE codigo = ?');
    $st->execute([trim($codigo)]);
    return (bool)$st->fetchColumn();
}

function guardarCurso($docente_id, $codigo, $nombre, $ciclo, $descripcion) {
    $pdo = obtenerConexionBD();
    $st = $pdo->prepare('INSERT INTO cursos (docente_id, codigo, nombre, ciclo, descripcion) VALUES (?, ?, ?, ?, ?)');
    $st->execute([(int)$docente_id, trim($codigo), trim($nombre), (int)$ciclo, trim($descripcion)]);
    return [
        'id'     => (int)$pdo->lastInsertId(),
        'codigo' => trim($codigo),
        'nombre' => trim($nombre),
    ];
}

// Elimina o archiva un curso del docente:
//  - Sin consultas registradas: eliminación física (curso creado por error).
//    Se borran también sus materiales, fragmentos, preguntas, alternativas y
//    asignaciones (ON DELETE CASCADE) y los archivos de uploads/.
//  - Con consultas: se archiva (eliminado_en) para conservar el historial.
// Devuelve 'eliminado', 'archivado' o '' si no se pudo.
function eliminarCurso($curso_id, $docente_id) {
    $pdo = obtenerConexionBD();
    $st = $pdo->prepare('SELECT 1 FROM cursos WHERE id = ? AND docente_id = ? AND eliminado_en IS NULL');
    $st->execute([(int)$curso_id, (int)$docente_id]);
    if (!$st->fetchColumn()) {
        return '';
    }

    $st = $pdo->prepare('SELECT COUNT(*) FROM consultas WHERE curso_id = ?');
    $st->execute([(int)$curso_id]);
    if ((int)$st->fetchColumn() > 0) {
        $pdo->prepare('UPDATE cursos SET eliminado_en = NOW() WHERE id = ?')->execute([(int)$curso_id]);
        return 'archivado';
    }

    $st = $pdo->prepare('SELECT archivo FROM materiales WHERE curso_id = ?');
    $st->execute([(int)$curso_id]);
    $archivos = $st->fetchAll(PDO::FETCH_COLUMN);

    $pdo->prepare('DELETE FROM cursos WHERE id = ?')->execute([(int)$curso_id]);

    foreach ($archivos as $archivo) {
        $ruta = __DIR__ . '/../uploads/' . basename($archivo);
        if (is_file($ruta)) {
            unlink($ruta);
        }
    }
    return 'eliminado';
}

// ========================= ASIGNACIÓN DE ESTUDIANTES =========================

// Estudiantes asignados al curso, con su resumen de evaluación
function obtenerEstudiantesDeCurso($curso_id) {
    $st = obtenerConexionBD()->prepare(
        'SELECT u.id, u.nombre, u.correo, ec.asignado_en, ec.intentos, ec.ultima_nota, ec.mejor_nota, ec.ultimo_intento_en
         FROM estudiante_curso ec
         JOIN usuarios u ON u.id = ec.estudiante_id
         WHERE ec.curso_id = ?
         ORDER BY u.nombre'
    );
    $st->execute([(int)$curso_id]);
    return $st->fetchAll();
}

// Asigna un estudiante (por correo) a un curso. Devuelve un mensaje de error o ''.
function asignarEstudianteACurso($curso_id, $correo) {
    $u = obtenerUsuarioPorCorreo($correo);
    if (!$u || $u['rol'] !== 'estudiante' || (int)$u['activo'] !== 1) {
        return 'No existe un estudiante activo registrado con ese correo.';
    }
    $st = obtenerConexionBD()->prepare('INSERT IGNORE INTO estudiante_curso (estudiante_id, curso_id) VALUES (?, ?)');
    $st->execute([(int)$u['id'], (int)$curso_id]);
    return $st->rowCount() > 0 ? '' : 'El estudiante ya estaba asignado a este curso.';
}

function retirarEstudianteDeCurso($curso_id, $estudiante_id) {
    $st = obtenerConexionBD()->prepare('DELETE FROM estudiante_curso WHERE curso_id = ? AND estudiante_id = ?');
    $st->execute([(int)$curso_id, (int)$estudiante_id]);
    return $st->rowCount() > 0;
}

// ========================= MATERIALES Y FRAGMENTOS =========================

// Materiales activos de los cursos indicados (opcionalmente de uno solo)
function obtenerMateriales($cursoIds, $curso_id = 0) {
    if ($curso_id > 0) {
        $cursoIds = in_array((int)$curso_id, $cursoIds, true) ? [(int)$curso_id] : [];
    }
    if (empty($cursoIds)) {
        return [];
    }
    $marcas = implode(',', array_fill(0, count($cursoIds), '?'));
    $st = obtenerConexionBD()->prepare(
        "SELECT m.*, c.nombre AS curso_nombre,
                (SELECT COUNT(*) FROM fragmentos f WHERE f.material_id = m.id) AS num_fragmentos
         FROM materiales m
         JOIN cursos c ON c.id = m.curso_id
         WHERE m.eliminado_en IS NULL AND m.curso_id IN ($marcas)
         ORDER BY m.id"
    );
    $st->execute($cursoIds);
    return $st->fetchAll();
}

function obtenerMaterialPorId($id) {
    $st = obtenerConexionBD()->prepare('SELECT * FROM materiales WHERE id = ?');
    $st->execute([(int)$id]);
    return $st->fetch() ?: null;
}

function obtenerFragmentosPorMaterial($material_id) {
    $st = obtenerConexionBD()->prepare('SELECT id, pagina, texto FROM fragmentos WHERE material_id = ? ORDER BY pagina, id');
    $st->execute([(int)$material_id]);
    return $st->fetchAll();
}

// Registra el material y divide el texto ingresado en fragmentos.
// PROTOTIPO: el texto lo ingresa el docente manualmente; la extracción
// automática desde PDF/DOCX es una funcionalidad pendiente (Hito 2).
// Cada párrafo se guarda como un fragmento con un número correlativo,
// que todavía no corresponde a la página real del documento.
function guardarMaterial($curso_id, $titulo, $unidad, $tipo, $archivo, $contenido = '') {
    $pdo = obtenerConexionBD();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('INSERT INTO materiales (curso_id, titulo, unidad, tipo, archivo) VALUES (?, ?, ?, ?, ?)');
        $st->execute([(int)$curso_id, trim($titulo), trim($unidad), trim($tipo), trim($archivo)]);
        $materialId = (int)$pdo->lastInsertId();

        $stFrag = $pdo->prepare('INSERT INTO fragmentos (material_id, pagina, texto) VALUES (?, ?, ?)');
        $numero = 1;
        foreach (preg_split('/\n\s*\n/', trim($contenido)) as $p) {
            $p = trim($p);
            if ($p !== '') {
                $stFrag->execute([$materialId, $numero++, $p]);
            }
        }

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $materialId;
}

// Eliminación lógica: el material deja de mostrarse y de usarse en el
// asistente, pero sus fragmentos se conservan para las consultas anteriores.
function eliminarMaterial($id, $cursoIdsDocente) {
    $m = obtenerMaterialPorId($id);
    if (!$m || $m['eliminado_en'] !== null || !in_array((int)$m['curso_id'], $cursoIdsDocente, true)) {
        return false;
    }
    $st = obtenerConexionBD()->prepare('UPDATE materiales SET eliminado_en = NOW() WHERE id = ?');
    return $st->execute([(int)$id]);
}

// ========================= CONSULTAS Y VALORACIONES =========================

// Consultas de los cursos indicados; si se pasa estudiante_id, solo las suyas
function obtenerConsultas($cursoIds, $estudiante_id = null, $curso_id = 0) {
    if ($curso_id > 0) {
        $cursoIds = in_array((int)$curso_id, $cursoIds, true) ? [(int)$curso_id] : [];
    }
    if (empty($cursoIds)) {
        return [];
    }
    $pdo = obtenerConexionBD();
    $marcas = implode(',', array_fill(0, count($cursoIds), '?'));
    $sql = "SELECT c.id, c.estudiante_id, u.nombre AS estudiante_nombre, c.curso_id, cu.nombre AS curso_nombre,
                   c.pregunta, c.respuesta, c.modalidad, c.tiempo_ms, c.abstencion, c.creado_en,
                   v.utilidad, v.reporte
            FROM consultas c
            JOIN usuarios u ON u.id = c.estudiante_id
            JOIN cursos cu ON cu.id = c.curso_id
            LEFT JOIN valoraciones v ON v.consulta_id = c.id
            WHERE c.curso_id IN ($marcas)";
    $params = $cursoIds;
    if ($estudiante_id !== null) {
        $sql .= ' AND c.estudiante_id = ?';
        $params[] = (int)$estudiante_id;
    }
    $sql .= ' ORDER BY c.creado_en DESC, c.id DESC';

    $st = $pdo->prepare($sql);
    $st->execute($params);
    $consultas = $st->fetchAll();
    if (!$consultas) {
        return [];
    }

    // Fuentes de todas las consultas en una sola query
    $ids = array_column($consultas, 'id');
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $stF = $pdo->prepare("SELECT cf.consulta_id, cf.puntaje, m.titulo AS documento, m.unidad, f.pagina, f.texto
                          FROM consulta_fuentes cf
                          JOIN fragmentos f ON f.id = cf.fragmento_id
                          JOIN materiales m ON m.id = f.material_id
                          WHERE cf.consulta_id IN ($marcas)
                          ORDER BY cf.posicion");
    $stF->execute($ids);
    $fuentesPorConsulta = [];
    foreach ($stF->fetchAll() as $f) {
        $cid = $f['consulta_id'];
        unset($f['consulta_id']);
        $fuentesPorConsulta[$cid][] = $f;
    }
    foreach ($consultas as &$c) {
        $c['fuentes'] = $fuentesPorConsulta[$c['id']] ?? [];
    }
    unset($c);
    return $consultas;
}

// Guarda la consulta con sus fuentes y los datos necesarios para el experimento
function guardarConsulta($estudiante_id, $curso_id, $pregunta, $resultado, $tiempo_ms, $config = CONFIG_ASISTENTE) {
    $pdo = obtenerConexionBD();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('INSERT INTO consultas
            (estudiante_id, curso_id, pregunta, respuesta, modalidad, modelo, temperatura, max_tokens, top_k, umbral, tiempo_ms, abstencion)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([
            (int)$estudiante_id, (int)$curso_id, trim($pregunta), $resultado['respuesta'],
            $config['modalidad'], $config['modelo'], $config['temperatura'], $config['max_tokens'],
            $config['top_k'], $config['umbral'], (int)$tiempo_ms, $resultado['encontrado'] ? 0 : 1
        ]);
        $consultaId = (int)$pdo->lastInsertId();

        $stF = $pdo->prepare('INSERT IGNORE INTO consulta_fuentes (consulta_id, fragmento_id, puntaje, posicion) VALUES (?, ?, ?, ?)');
        foreach ($resultado['fuentes'] as $i => $f) {
            $stF->execute([$consultaId, (int)$f['fragmento_id'], $f['puntaje'], $i + 1]);
        }
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $consultaId;
}

// Solo el estudiante dueño de la consulta puede valorarla.
// La utilidad y el reporte pueden llegar en llamadas separadas: se mantiene una fila por consulta.
function guardarValoracion($consulta_id, $estudiante_id, $utilidad, $reporte = null) {
    $utilidad = in_array($utilidad, ['util', 'parcial', 'no_util'], true) ? $utilidad : null;
    $reporte  = in_array($reporte, ['incorrecta', 'incompleta', 'fuente_no_relacionada', 'no_sustentada'], true) ? $reporte : null;
    if ($utilidad === null && $reporte === null) {
        return false;
    }

    $pdo = obtenerConexionBD();
    $st = $pdo->prepare('SELECT 1 FROM consultas WHERE id = ? AND estudiante_id = ?');
    $st->execute([(int)$consulta_id, (int)$estudiante_id]);
    if (!$st->fetchColumn()) {
        return false;
    }

    $st = $pdo->prepare('INSERT INTO valoraciones (consulta_id, utilidad, reporte) VALUES (?, ?, ?)
                         ON DUPLICATE KEY UPDATE utilidad = COALESCE(VALUES(utilidad), utilidad),
                                                 reporte  = COALESCE(VALUES(reporte), reporte)');
    return $st->execute([(int)$consulta_id, $utilidad, $reporte]);
}

// Normaliza texto eliminando tildes y diacríticos
function normalizarTextoRAG($str) {
    $str = mb_strtolower($str, 'UTF-8');
    return str_replace(['á','é','í','ó','ú','ü','ñ'], ['a','e','i','o','u','u','n'], $str);
}

// ========================= ASISTENTE: RECUPERACIÓN POR PALABRAS CLAVE =========================
// Línea base del Hito 1. No usa un modelo de lenguaje: devuelve el fragmento
// más relevante del material activo del curso o se abstiene si ninguno
// alcanza el umbral de coincidencia.
function procesarConsultaRAG($curso_id, $pregunta) {
    $curso = obtenerCursoPorId($curso_id);
    $nombreCurso = $curso ? $curso['nombre'] : 'este curso';
    $sinInfo = [
        'encontrado' => false,
        'respuesta'  => "No se encontró información suficiente en los materiales académicos registrados para {$nombreCurso}. El asistente solo responde con el material cargado por el docente.",
        'fuentes'    => []
    ];

    $palabras = preg_split('/[\s,\.¿\?\!;:\"\'\(\)\-]+/u', normalizarTextoRAG($pregunta));
    $stopwords = [
        'que', 'cual', 'cuales', 'como', 'para', 'sirve', 'sirven', 'una', 'uno', 'unos', 'unas',
        'los', 'las', 'del', 'por', 'con', 'entre', 'sobre', 'este', 'esta', 'estos', 'estas',
        'ser', 'son', 'era', 'fue', 'tiene', 'tienen', 'hace', 'hacen', 'segun', 'definicion',
        'concepto', 'explica', 'diferencia', 'ejemplo', 'puede', 'pueden', 'todo', 'toda'
    ];
    $keywords = array_values(array_filter($palabras, function ($w) use ($stopwords) {
        return mb_strlen($w) >= 3 && !in_array($w, $stopwords, true);
    }));

    $totalKw = count($keywords);
    if ($totalKw === 0) {
        return $sinInfo;
    }

    // Umbral: con 1 o 2 palabras clave deben coincidir todas; con 3 o más, al menos el 50 %.
    $umbralMinimo = ($totalKw <= 2) ? $totalKw : (int)ceil($totalKw * CONFIG_ASISTENTE['umbral']);

    // Solo fragmentos de materiales activos del curso consultado
    $st = obtenerConexionBD()->prepare('SELECT f.id AS fragmento_id, f.pagina, f.texto, m.titulo, m.unidad
                                        FROM fragmentos f
                                        JOIN materiales m ON m.id = f.material_id
                                        WHERE m.curso_id = ? AND m.eliminado_en IS NULL');
    $st->execute([(int)$curso_id]);

    $candidatos = [];
    foreach ($st->fetchAll() as $frag) {
        $textoNorm = normalizarTextoRAG($frag['texto']);
        $coincidencias = 0;
        foreach ($keywords as $kw) {
            if (mb_strpos($textoNorm, $kw) !== false) {
                $coincidencias++;
            }
        }
        // Bonificación por pares de palabras consecutivas de la pregunta
        $bonus = 0;
        for ($i = 0; $i < $totalKw - 1; $i++) {
            if (mb_strpos($textoNorm, $keywords[$i] . ' ' . $keywords[$i + 1]) !== false) {
                $bonus += 2;
            }
        }
        if ($coincidencias >= $umbralMinimo) {
            $candidatos[] = [
                'puntaje'      => $coincidencias + $bonus,
                'fragmento_id' => (int)$frag['fragmento_id'],
                'documento'    => $frag['titulo'],
                'unidad'       => $frag['unidad'],
                'pagina'       => $frag['pagina'],
                'texto'        => $frag['texto']
            ];
        }
    }

    if (empty($candidatos)) {
        return $sinInfo;
    }

    usort($candidatos, function ($a, $b) {
        return $b['puntaje'] <=> $a['puntaje'];
    });
    $fuentes = array_slice($candidatos, 0, CONFIG_ASISTENTE['top_k']);
    $top = $fuentes[0];

    return [
        'encontrado' => true,
        'respuesta'  => "De acuerdo con el material del curso ({$top['unidad']}): " . $top['texto'],
        'fuentes'    => $fuentes
    ];
}

// ========================= BANCO DE PREGUNTAS Y EVALUACIONES =========================

// Preguntas del curso con sus alternativas (tabla pregunta_opciones)
function obtenerPreguntasBanco($curso_id) {
    $pdo = obtenerConexionBD();
    $st = $pdo->prepare('SELECT * FROM preguntas_banco WHERE curso_id = ? ORDER BY id');
    $st->execute([(int)$curso_id]);
    $preguntas = $st->fetchAll();
    if (!$preguntas) {
        return [];
    }

    $ids = array_column($preguntas, 'id');
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $stO = $pdo->prepare("SELECT id, pregunta_id, texto, es_correcta FROM pregunta_opciones
                          WHERE pregunta_id IN ($marcas) ORDER BY pregunta_id, orden, id");
    $stO->execute($ids);
    $opciones = [];
    foreach ($stO->fetchAll() as $o) {
        $opciones[$o['pregunta_id']][] = [
            'id'          => (int)$o['id'],
            'texto'       => $o['texto'],
            'es_correcta' => (bool)$o['es_correcta']
        ];
    }
    foreach ($preguntas as &$p) {
        $p['opciones'] = $opciones[$p['id']] ?? [];
    }
    unset($p);
    return $preguntas;
}

// Registra la pregunta y sus alternativas (la correcta va primero)
function guardarPreguntaBanco($curso_id, $enunciado, $opcion_correcta, $opciones_incorrectas, $explicacion = '') {
    $pdo = obtenerConexionBD();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('INSERT INTO preguntas_banco (curso_id, enunciado, explicacion) VALUES (?, ?, ?)');
        $st->execute([(int)$curso_id, trim($enunciado), trim($explicacion)]);
        $preguntaId = (int)$pdo->lastInsertId();

        $stO = $pdo->prepare('INSERT INTO pregunta_opciones (pregunta_id, texto, es_correcta, orden) VALUES (?, ?, ?, ?)');
        $stO->execute([$preguntaId, trim($opcion_correcta), 1, 1]);
        $orden = 2;
        foreach ($opciones_incorrectas as $txt) {
            $stO->execute([$preguntaId, trim($txt), 0, $orden++]);
        }
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $preguntaId;
}

// Califica la evaluación. $respuestasUsuario = [pregunta_id => opcion_id].
// Si se indica el estudiante, actualiza su resumen en estudiante_curso.
function evaluarRespuestasQuiz($curso_id, $respuestasUsuario, $estudiante_id = null) {
    $banco = obtenerPreguntasBanco($curso_id);
    $total = count($banco);
    if ($total === 0) {
        return ['total' => 0, 'correctas' => 0, 'nota' => 0, 'detalles' => []];
    }

    $correctas = 0;
    $detalles = [];
    foreach ($banco as $p) {
        $elegida = isset($respuestasUsuario[$p['id']]) ? (int)$respuestasUsuario[$p['id']] : 0;
        $textoElegido = '';
        $textoCorrecto = '';
        $esCorrecta = false;
        foreach ($p['opciones'] as $o) {
            if ($o['es_correcta']) {
                $textoCorrecto = $o['texto'];
            }
            // Solo se acepta una alternativa que pertenezca a esta pregunta
            if ($o['id'] === $elegida) {
                $textoElegido = $o['texto'];
                $esCorrecta = $o['es_correcta'];
            }
        }
        if ($esCorrecta) {
            $correctas++;
        }
        $detalles[] = [
            'enunciado'       => $p['enunciado'],
            'respuesta_dada'  => $textoElegido,
            'opcion_correcta' => $textoCorrecto,
            'es_correcta'     => $esCorrecta,
            'explicacion'     => (string)$p['explicacion']
        ];
    }

    $nota = round(($correctas / $total) * 20, 1);
    if ($estudiante_id !== null) {
        registrarIntentoEvaluacion($estudiante_id, $curso_id, $nota);
    }

    return ['total' => $total, 'correctas' => $correctas, 'nota' => $nota, 'detalles' => $detalles];
}

// Actualiza el resumen de evaluación del estudiante en el curso
function registrarIntentoEvaluacion($estudiante_id, $curso_id, $nota) {
    $st = obtenerConexionBD()->prepare(
        'UPDATE estudiante_curso
         SET intentos = intentos + 1,
             ultima_nota = ?,
             mejor_nota = GREATEST(COALESCE(mejor_nota, 0), ?),
             ultimo_intento_en = NOW()
         WHERE estudiante_id = ? AND curso_id = ?'
    );
    return $st->execute([$nota, $nota, (int)$estudiante_id, (int)$curso_id]);
}

function obtenerResumenEvaluacion($estudiante_id, $curso_id) {
    $st = obtenerConexionBD()->prepare('SELECT intentos, ultima_nota, mejor_nota, ultimo_intento_en
                                        FROM estudiante_curso WHERE estudiante_id = ? AND curso_id = ?');
    $st->execute([(int)$estudiante_id, (int)$curso_id]);
    return $st->fetch() ?: null;
}

// ========================= ESTADÍSTICAS =========================

// Estadísticas limitadas a los cursos indicados (los del docente)
function obtenerEstadisticas($cursoIds) {
    $vacio = [
        'total_consultas' => 0, 'total_abstenciones' => 0, 'tiempo_promedio_ms' => null,
        'total_materiales' => 0, 'total_fragmentos' => 0, 'total_banco_preguntas' => 0,
        'total_estudiantes' => 0, 'utiles' => 0, 'parciales' => 0, 'no_utiles' => 0,
        'total_valoradas' => 0, 'porcentaje_util' => null,
        'reportes' => ['incorrecta' => 0, 'incompleta' => 0, 'fuente_no_relacionada' => 0, 'no_sustentada' => 0],
        'por_curso' => []
    ];
    if (empty($cursoIds)) {
        return $vacio;
    }

    $pdo = obtenerConexionBD();
    $marcas = implode(',', array_fill(0, count($cursoIds), '?'));
    $uno = function ($sql) use ($pdo, $cursoIds) {
        $st = $pdo->prepare($sql);
        $st->execute($cursoIds);
        return $st->fetchColumn();
    };

    $s = $vacio;
    $s['total_consultas']       = (int)$uno("SELECT COUNT(*) FROM consultas WHERE curso_id IN ($marcas)");
    $s['total_abstenciones']    = (int)$uno("SELECT COUNT(*) FROM consultas WHERE abstencion = 1 AND curso_id IN ($marcas)");
    $prom                       = $uno("SELECT AVG(tiempo_ms) FROM consultas WHERE curso_id IN ($marcas)");
    $s['tiempo_promedio_ms']    = $prom !== null ? (int)round($prom) : null;
    $s['total_materiales']      = (int)$uno("SELECT COUNT(*) FROM materiales WHERE eliminado_en IS NULL AND curso_id IN ($marcas)");
    $s['total_fragmentos']      = (int)$uno("SELECT COUNT(*) FROM fragmentos f JOIN materiales m ON m.id = f.material_id
                                             WHERE m.eliminado_en IS NULL AND m.curso_id IN ($marcas)");
    $s['total_banco_preguntas'] = (int)$uno("SELECT COUNT(*) FROM preguntas_banco WHERE curso_id IN ($marcas)");
    $s['total_estudiantes']     = (int)$uno("SELECT COUNT(DISTINCT estudiante_id) FROM estudiante_curso WHERE curso_id IN ($marcas)");

    $st = $pdo->prepare("SELECT v.utilidad, v.reporte FROM valoraciones v
                         JOIN consultas c ON c.id = v.consulta_id WHERE c.curso_id IN ($marcas)");
    $st->execute($cursoIds);
    foreach ($st->fetchAll() as $v) {
        if ($v['utilidad'] === 'util')    $s['utiles']++;
        if ($v['utilidad'] === 'parcial') $s['parciales']++;
        if ($v['utilidad'] === 'no_util') $s['no_utiles']++;
        if ($v['reporte'] !== null)       $s['reportes'][$v['reporte']]++;
    }
    $s['total_valoradas'] = $s['utiles'] + $s['parciales'] + $s['no_utiles'];
    // Sin valoraciones no hay porcentaje (se muestra "Sin datos", no 100 %)
    $s['porcentaje_util'] = $s['total_valoradas'] > 0 ? (int)round($s['utiles'] / $s['total_valoradas'] * 100) : null;

    $st = $pdo->prepare("SELECT c.id, c.codigo, c.nombre, c.ciclo,
               (SELECT COUNT(*) FROM materiales m WHERE m.curso_id = c.id AND m.eliminado_en IS NULL) AS materiales,
               (SELECT COUNT(*) FROM fragmentos f JOIN materiales m ON m.id = f.material_id
                 WHERE m.curso_id = c.id AND m.eliminado_en IS NULL) AS fragmentos,
               (SELECT COUNT(*) FROM consultas q WHERE q.curso_id = c.id) AS consultas,
               (SELECT COUNT(*) FROM estudiante_curso ec WHERE ec.curso_id = c.id) AS estudiantes,
               (SELECT AVG(ec.mejor_nota) FROM estudiante_curso ec WHERE ec.curso_id = c.id) AS promedio_mejor_nota
        FROM cursos c WHERE c.id IN ($marcas) ORDER BY c.id");
    $st->execute($cursoIds);
    $s['por_curso'] = $st->fetchAll();

    return $s;
}

// ========================= MODIFICACIÓN DE DATOS =========================

// Actualiza un curso del docente. Devuelve un mensaje de error o ''.
function actualizarCurso($curso_id, $docente_id, $codigo, $nombre, $ciclo, $descripcion) {
    $pdo = obtenerConexionBD();
    $st = $pdo->prepare('SELECT 1 FROM cursos WHERE codigo = ? AND id <> ?');
    $st->execute([trim($codigo), (int)$curso_id]);
    if ($st->fetchColumn()) {
        return 'Ya existe otro curso con ese código (puede estar archivado).';
    }
    $st = $pdo->prepare('UPDATE cursos SET codigo = ?, nombre = ?, ciclo = ?, descripcion = ?
                         WHERE id = ? AND docente_id = ? AND eliminado_en IS NULL');
    $st->execute([trim($codigo), trim($nombre), (int)$ciclo, trim($descripcion), (int)$curso_id, (int)$docente_id]);
    return '';
}

// Actualiza los datos descriptivos de un material activo de los cursos del docente
function actualizarMaterial($material_id, $cursoIdsDocente, $titulo, $unidad, $tipo) {
    $m = obtenerMaterialPorId($material_id);
    if (!$m || $m['eliminado_en'] !== null || !in_array((int)$m['curso_id'], $cursoIdsDocente, true)) {
        return false;
    }
    $st = obtenerConexionBD()->prepare('UPDATE materiales SET titulo = ?, unidad = ?, tipo = ? WHERE id = ?');
    return $st->execute([trim($titulo), trim($unidad), trim($tipo), (int)$material_id]);
}

// Pregunta con sus alternativas, solo si pertenece a uno de los cursos indicados
function obtenerPreguntaPorId($pregunta_id, $cursoIds) {
    $st = obtenerConexionBD()->prepare('SELECT * FROM preguntas_banco WHERE id = ?');
    $st->execute([(int)$pregunta_id]);
    $p = $st->fetch();
    if (!$p || !in_array((int)$p['curso_id'], $cursoIds, true)) {
        return null;
    }
    foreach (obtenerPreguntasBanco($p['curso_id']) as $q) {
        if ((int)$q['id'] === (int)$pregunta_id) {
            return $q;
        }
    }
    return null;
}

// Actualiza el enunciado, la explicación y reemplaza las alternativas
function actualizarPreguntaBanco($pregunta_id, $cursoIds, $enunciado, $opcion_correcta, $opciones_incorrectas, $explicacion = '') {
    if (!obtenerPreguntaPorId($pregunta_id, $cursoIds)) {
        return false;
    }
    $pdo = obtenerConexionBD();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE preguntas_banco SET enunciado = ?, explicacion = ? WHERE id = ?')
            ->execute([trim($enunciado), trim($explicacion), (int)$pregunta_id]);
        $pdo->prepare('DELETE FROM pregunta_opciones WHERE pregunta_id = ?')->execute([(int)$pregunta_id]);
        $stO = $pdo->prepare('INSERT INTO pregunta_opciones (pregunta_id, texto, es_correcta, orden) VALUES (?, ?, ?, ?)');
        $stO->execute([(int)$pregunta_id, trim($opcion_correcta), 1, 1]);
        $orden = 2;
        foreach ($opciones_incorrectas as $txt) {
            $stO->execute([(int)$pregunta_id, trim($txt), 0, $orden++]);
        }
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    return true;
}

// Elimina la pregunta (sus alternativas se borran por ON DELETE CASCADE)
function eliminarPreguntaBanco($pregunta_id, $cursoIds) {
    if (!obtenerPreguntaPorId($pregunta_id, $cursoIds)) {
        return false;
    }
    $st = obtenerConexionBD()->prepare('DELETE FROM preguntas_banco WHERE id = ?');
    return $st->execute([(int)$pregunta_id]);
}
