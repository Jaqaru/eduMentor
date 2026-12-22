<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente mínimo de la API de Gemini (endpoint generateContent).
 * Cualquier fallo se lanza como RuntimeException para que el asistente
 * pueda responder con el motor de palabras clave (respaldo).
 */
class GeminiClient
{
    public function disponible(): bool
    {
        return (bool) config('gemini.habilitado') && !empty(config('gemini.api_key'));
    }

    public function modelo(): string
    {
        return (string) config('gemini.modelo');
    }

    /**
     * Envía la instrucción de sistema y el mensaje del usuario; devuelve el texto generado.
     */
    public function generar(string $instruccionSistema, string $mensaje): string
    {
        if (!$this->disponible()) {
            throw new RuntimeException('Gemini no está configurado (falta GEMINI_API_KEY).');
        }

        $url = rtrim(config('gemini.url'), '/') . '/' . $this->modelo() . ':generateContent';

        try {
            $respuesta = Http::timeout(config('gemini.timeout'))
                ->acceptJson()
                ->withHeaders(['x-goog-api-key' => config('gemini.api_key')])
                ->post($url, [
                    'systemInstruction' => ['parts' => [['text' => $instruccionSistema]]],
                    'contents' => [[
                        'role'  => 'user',
                        'parts' => [['text' => $mensaje]],
                    ]],
                    'generationConfig' => [
                        'temperature'     => config('gemini.temperatura'),
                        'maxOutputTokens' => config('gemini.max_tokens'),
                    ],
                ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo conectar con Gemini: ' . $e->getMessage(), 0, $e);
        }

        if ($respuesta->failed()) {
            $detalle = $respuesta->json('error.message') ?? $respuesta->body();
            throw new RuntimeException('Gemini respondió HTTP ' . $respuesta->status() . ': ' . mb_substr((string) $detalle, 0, 300));
        }

        // Une las partes de texto del primer candidato (se omiten las partes de "pensamiento")
        $partes = $respuesta->json('candidates.0.content.parts') ?? [];
        $texto = '';
        foreach ($partes as $parte) {
            if (isset($parte['text']) && empty($parte['thought'])) {
                $texto .= $parte['text'];
            }
        }

        $texto = trim($texto);
        if ($texto === '') {
            $motivo = $respuesta->json('candidates.0.finishReason') ?? $respuesta->json('promptFeedback.blockReason') ?? 'desconocido';
            throw new RuntimeException("Gemini devolvió una respuesta vacía (motivo: {$motivo}).");
        }

        return $texto;
    }
}
