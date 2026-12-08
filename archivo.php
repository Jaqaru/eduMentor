<?php
/**
 * EduMentor RAG - Descarga protegida de materiales
 * Los archivos de uploads/ no son accesibles por URL directa: se entregan
 * por aquí solo si el usuario tiene acceso al curso del material.
 */
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/datos.php';

protegerPagina(['docente', 'estudiante']);

$usuario  = obtenerUsuarioActual();
$material = obtenerMaterialPorId((int)($_GET['id'] ?? 0));
$ruta     = $material ? __DIR__ . '/uploads/' . basename($material['archivo']) : '';

if (!$material || $material['eliminado_en'] !== null
    || !puedeAccederCurso($usuario, $material['curso_id']) || !is_file($ruta)) {
    http_response_code(404);
    exit('Archivo no encontrado.');
}

$ext  = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
$tipo = $ext === 'pdf'
    ? 'application/pdf'
    : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
// Nombre de descarga sin el prefijo único
$nombre = preg_replace('/^[0-9a-f]+_/', '', basename($ruta));

header('Content-Type: ' . $tipo);
header('Content-Length: ' . filesize($ruta));
header('Content-Disposition: ' . ($ext === 'pdf' ? 'inline' : 'attachment') . '; filename="' . $nombre . '"');
header('X-Content-Type-Options: nosniff');
readfile($ruta);
