<?php

namespace App\Support;

class Texto
{
    // Iniciales para los avatares (máximo dos palabras)
    public static function iniciales(?string $nombre): string
    {
        $ini = '';
        foreach (array_slice(preg_split('/\s+/', trim((string) $nombre)) ?: [], 0, 2) as $p) {
            $ini .= mb_strtoupper(mb_substr($p, 0, 1));
        }
        return $ini !== '' ? $ini : '?';
    }

    // Minúsculas sin tildes, para comparar palabras clave
    public static function normalizar(string $texto): string
    {
        $texto = mb_strtolower($texto, 'UTF-8');
        return str_replace(['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'u', 'n'], $texto);
    }

    // Fecha corta para listas: 21/11/2026 09:40
    public static function fecha($fecha): string
    {
        $t = strtotime((string) $fecha);
        return $t ? date('d/m/Y H:i', $t) : '';
    }

    // Extensión del archivo en mayúsculas (PDF, DOCX) para las insignias
    public static function extension(?string $archivo): string
    {
        $ext = strtoupper(pathinfo((string) $archivo, PATHINFO_EXTENSION));
        return $ext !== '' ? $ext : 'DOC';
    }
}
