<?php

/*
| Configuración del asistente con IA (propuesta de la Unidad II).
| Los valores se leen del .env; la API key nunca se escribe en el código.
*/
return [
    // Si es false, o no hay API key, el asistente usa solo el motor de palabras clave
    'habilitado'  => env('GEMINI_HABILITADO', true),
    'api_key'     => env('GEMINI_API_KEY'),
    'modelo'      => env('GEMINI_MODEL', 'gemini-3.1-flash-lite'),
    'url'         => 'https://generativelanguage.googleapis.com/v1beta/models',

    // Google recomienda dejar la temperatura en 0.2 para la familia Gemini 3
    'temperatura' => (float) env('GEMINI_TEMPERATURA', 0.2),
    'max_tokens'  => (int) env('GEMINI_MAX_TOKENS', 2048),
    'timeout'     => (int) env('GEMINI_TIMEOUT', 25),

    // Recuperación (RAG): fragmentos que se envían al modelo como contexto
    'top_k'       => (int) env('RAG_TOP_K', 5),
];
