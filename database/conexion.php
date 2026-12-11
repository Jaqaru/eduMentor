<?php
/**
 * EduMentor RAG - Conexión PDO a MySQL (XAMPP)
 * Aplicaciones Distribuidas I - Grupo 03
 *
 * Orden de configuración:
 *   1. database/config.local.php, si existe (servidor del docente / hosting).
 *      Este archivo NO se sube a GitHub (.gitignore); se sube solo por FTP.
 *   2. Variables de entorno DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.
 *   3. Valores por defecto para XAMPP local (usuario root, sin clave).
 */

function obtenerConexionBD() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $cfg = [];
    if (is_file(__DIR__ . '/config.local.php')) {
        $cfg = require __DIR__ . '/config.local.php';
    }

    $host    = $cfg['host']    ?? (getenv('DB_HOST') ?: '127.0.0.1');
    $puerto  = $cfg['puerto']  ?? (getenv('DB_PORT') ?: '3306');
    $dbname  = $cfg['bd']      ?? (getenv('DB_NAME') ?: 'edumentor');
    $usuario = $cfg['usuario'] ?? (getenv('DB_USER') ?: 'root');
    $clave   = $cfg['clave']   ?? (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

    try {
        $dsn = "mysql:host={$host};port={$puerto};dbname={$dbname};charset=utf8mb4";
        $pdo = new PDO($dsn, $usuario, $clave, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        // No se muestran credenciales ni detalles internos al usuario.
        error_log('EduMentor - error de conexión MySQL: ' . $e->getMessage());
        http_response_code(500);
        $msg = 'No se pudo conectar con la base de datos. Verifica que MySQL esté iniciado y que los datos de conexión sean correctos.';
        foreach (headers_list() as $h) {
            if (stripos($h, 'application/json') !== false) {
                die(json_encode(['error' => $msg]));
            }
        }
        die('<p style="font-family:sans-serif;padding:20px;color:#a00">' . htmlspecialchars($msg) . '</p>');
    }
}