<?php

use App\Services\AsistenteService;
use App\Services\GeminiClient;
use App\Services\RecuperadorService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Prueba de la IA:
|   php artisan edumentor:probar-ia                 -> solo verifica la conexión con Gemini
|   php artisan edumentor:probar-ia 1 "¿Qué es REST?" -> prueba el flujo RAG completo con el curso 1
|   ... --fragmentos                                  -> muestra además los fragmentos recuperados
| No guarda nada en la base de datos.
*/
Artisan::command('edumentor:probar-ia {curso?} {pregunta?} {--fragmentos}', function (GeminiClient $gemini, AsistenteService $asistente, RecuperadorService $recuperador) {
    if (!$gemini->disponible()) {
        $this->error('Gemini no está configurado: revisa GEMINI_API_KEY en el .env y ejecuta php artisan config:clear');
        return 1;
    }

    $this->info('Modelo: ' . $gemini->modelo());

    $cursoId = (int) $this->argument('curso');
    $pregunta = (string) $this->argument('pregunta');

    try {
        if ($cursoId > 0 && $pregunta !== '') {
            if ($this->option('fragmentos')) {
                $this->line('Fragmentos recuperados (top ' . config('gemini.top_k') . '):');
                foreach ($recuperador->buscar($cursoId, $pregunta, (int) config('gemini.top_k')) as $i => $f) {
                    $this->line(sprintf('  %d) [%s] %s - frag. %s: %s', $i + 1, $f['puntaje'], $f['documento'], $f['pagina'],
                        mb_substr(preg_replace('/\s+/u', ' ', $f['texto']), 0, 90) . '...'));
                }
                $this->newLine();
            }
            $inicio = microtime(true);
            $r = $asistente->responderConRag($cursoId, $pregunta);
            $this->line('Tiempo: ' . (int) round((microtime(true) - $inicio) * 1000) . ' ms');
            $this->line('Encontrado: ' . ($r['encontrado'] ? 'sí' : 'no (abstención)'));
            $this->newLine();
            $this->line($r['respuesta']);
            foreach ($r['fuentes'] as $i => $f) {
                $this->line('[' . ($i + 1) . "] {$f['documento']} - {$f['unidad']} (fragmento {$f['pagina']})");
            }
        } else {
            $this->line('Respuesta: ' . $gemini->generar('Responde en una sola línea.', 'Di "Conexión correcta con EduMentor".'));
        }
    } catch (\Throwable $e) {
        $this->error($e->getMessage());
        return 1;
    }

    return 0;
})->purpose('Prueba la conexión con Gemini y el flujo RAG del asistente');
