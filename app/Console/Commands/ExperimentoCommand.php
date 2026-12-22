<?php

namespace App\Console\Commands;

use App\Models\Curso;
use App\Models\Usuario;
use App\Services\AsistenteService;
use App\Services\ConsultaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Experimento del Plan de Investigación: LLM sin recuperación (llm_base) frente a RAG.
 * Ambas condiciones usan el mismo modelo, temperatura y límite de tokens.
 * Opcionalmente se agrega palabras_clave como referencia descriptiva (Hito 1).
 *
 * Lee un CSV de preguntas, ejecuta cada una en las modalidades indicadas sobre el
 * mismo curso, guarda las consultas con es_experimento = 1 y genera:
 *   - resultados_<fecha>.csv     : todos los datos (para el docente / anexos)
 *   - evaluador1_<fecha>.csv     : respuestas en orden aleatorio, sin modalidad
 *   - evaluador2_<fecha>.csv     : igual, para el segundo evaluador
 *   - clave_<fecha>.csv          : qué modalidad corresponde a cada código
 *
 * Uso:
 *   php artisan edumentor:experimento 1 --estudiante=correo@uns.edu.pe
 *   php artisan edumentor:experimento 1 --estudiante=... --archivo=storage/app/experimento/preguntas.csv --pausa=5
 */
class ExperimentoCommand extends Command
{
    protected $signature = 'edumentor:experimento
        {curso : ID del curso con el material cargado}
        {--estudiante= : Correo de la cuenta de estudiante de prueba que registrará las consultas}
        {--archivo= : CSV de preguntas (por defecto storage/app/experimento/preguntas.csv)}
        {--pausa=5 : Segundos de espera entre llamadas a Gemini}
        {--limite=0 : Ejecutar solo las primeras N preguntas (para una prueba corta)}
        {--modalidades=llm_base,rag : Condiciones separadas por coma (llm_base, rag, palabras_clave)}
        {--ids= : Ejecutar solo estas preguntas, separadas por coma (por ejemplo P11,P24) para repetir las que fallaron}';

    protected $description = 'Ejecuta el experimento LLM sin recuperación vs RAG y exporta los CSV para la evaluación humana';

    private const VALIDAS = ['llm_base', 'rag', 'palabras_clave'];

    private array $modalidades = [];

    public function handle(AsistenteService $asistente, ConsultaService $consultas): int
    {
        $this->modalidades = array_values(array_intersect(self::VALIDAS,
            array_map('trim', explode(',', (string) $this->option('modalidades')))));
        if (empty($this->modalidades)) {
            $this->error('Modalidades no válidas. Usa: llm_base, rag, palabras_clave');
            return self::FAILURE;
        }

        $curso = Curso::find((int) $this->argument('curso'));
        if (!$curso) {
            $this->error('No existe el curso indicado.');
            return self::FAILURE;
        }

        $estudiante = Usuario::where('correo', (string) $this->option('estudiante'))->where('rol', 'estudiante')->first();
        if (!$estudiante) {
            $this->error('Indica una cuenta de estudiante válida con --estudiante=correo');
            return self::FAILURE;
        }

        $archivo = $this->option('archivo') ?: storage_path('app/experimento/preguntas.csv');
        if (!is_file($archivo)) {
            $this->error("No se encontró el archivo de preguntas: {$archivo}");
            $this->line('Usa como modelo database/experimento/preguntas_plantilla.csv');
            return self::FAILURE;
        }

        $preguntas = $this->leerPreguntas($archivo);
        if ($this->option('ids')) {
            $ids = array_map(fn ($x) => strtoupper(trim($x)), explode(',', (string) $this->option('ids')));
            $preguntas = array_values(array_filter($preguntas, fn ($p) => in_array(strtoupper($p['id']), $ids, true)));
        }
        if ((int) $this->option('limite') > 0) {
            $preguntas = array_slice($preguntas, 0, (int) $this->option('limite'));
        }
        if (empty($preguntas)) {
            $this->error('El archivo no tiene preguntas válidas.');
            return self::FAILURE;
        }

        $this->info("Curso: {$curso->nombre} | Preguntas: " . count($preguntas) . ' | Modalidades: ' . implode(', ', $this->modalidades));
        $this->info('Modelo: ' . config('gemini.modelo') . ' | Temperatura: ' . config('gemini.temperatura') . ' | Top-k: ' . config('gemini.top_k'));
        if (!$this->confirm('Se registrarán ' . (count($preguntas) * count($this->modalidades)) . ' consultas marcadas como experimento. ¿Continuar?', true)) {
            return self::SUCCESS;
        }

        $filas = [];
        $barra = $this->output->createProgressBar(count($preguntas) * count($this->modalidades));
        $barra->start();

        foreach ($preguntas as $p) {
            foreach ($this->modalidades as $modalidad) {
                $error = '';
                $inicio = microtime(true);
                try {
                    // Sin respaldo: si Gemini falla, se anota el error en lugar de mezclar modalidades
                    $r = match ($modalidad) {
                        'rag'      => $asistente->responderConRag($curso->id, $p['pregunta']),
                        'llm_base' => $asistente->responderSinRecuperacion($curso->id, $p['pregunta']),
                        default    => $asistente->responderPorPalabras($curso->id, $p['pregunta']),
                    };
                } catch (\Throwable $e) {
                    $r = null;
                    $error = mb_substr($e->getMessage(), 0, 250);
                }
                $tiempo = (int) round((microtime(true) - $inicio) * 1000);

                $consultaId = '';
                if ($r) {
                    $consultaId = $consultas->guardar($estudiante->id, $curso->id, $p['pregunta'], $r, $tiempo, true)->id;
                }

                $filas[] = [
                    'id'                 => $p['id'],
                    'tipo'               => $p['tipo'],
                    'categoria'          => $p['categoria'],
                    'dificultad'         => $p['dificultad'],
                    'pregunta'           => $p['pregunta'],
                    'respuesta_esperada' => $p['respuesta_esperada'],
                    'fuente_esperada'    => $p['fuente_esperada'],
                    'modalidad'          => $modalidad,
                    'consulta_id'        => $consultaId,
                    'respuesta'          => $r['respuesta'] ?? '',
                    'abstencion'         => $r ? ($r['encontrado'] ? 0 : 1) : '',
                    'fuentes'            => $r ? $this->textoFuentes($r['fuentes']) : '',
                    'tiempo_ms'          => $tiempo,
                    'error'              => $error,
                ];
                $barra->advance();

                // Pausa tras cada llamada al modelo (las abstenciones previas de RAG no llaman a Gemini)
                if ($modalidad === 'llm_base' || ($modalidad === 'rag' && $r && $r['encontrado'])) {
                    sleep(max(0, (int) $this->option('pausa')));
                }
            }
        }
        $barra->finish();
        $this->newLine(2);

        $rutas = $this->exportar($filas);

        $errores = count(array_filter($filas, fn ($f) => $f['error'] !== ''));
        $this->table(['Modalidad', 'Respuestas', 'Abstenciones', 'Errores', 'Tiempo promedio (ms)'], array_map(function ($m) use ($filas) {
            $sub = array_filter($filas, fn ($f) => $f['modalidad'] === $m);
            $ok = array_filter($sub, fn ($f) => $f['error'] === '');
            return [
                $m,
                count($sub),
                count(array_filter($ok, fn ($f) => (int) $f['abstencion'] === 1)),
                count($sub) - count($ok),
                $ok ? (int) round(array_sum(array_column($ok, 'tiempo_ms')) / count($ok)) : '-',
            ];
        }, $this->modalidades));

        if ($errores > 0) {
            $this->warn("{$errores} respuestas tuvieron error (revisa la columna 'error'). Puedes repetirlas más tarde.");
        }
        $this->info('Archivos generados:');
        foreach ($rutas as $r) {
            $this->line('  ' . $r);
        }

        return self::SUCCESS;
    }

    private function leerPreguntas(string $archivo): array
    {
        $contenido = file_get_contents($archivo);
        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido);        // quita BOM
        $lineas = preg_split('/\r\n|\n|\r/', trim($contenido));
        $sep = substr_count($lineas[0] ?? '', ';') >= substr_count($lineas[0] ?? '', ',') ? ';' : ',';

        $cabecera = array_map(fn ($c) => strtolower(trim($c)), str_getcsv(array_shift($lineas), $sep, '"', ''));
        $preguntas = [];
        foreach ($lineas as $n => $linea) {
            if (trim($linea) === '') {
                continue;
            }
            $datos = array_pad(str_getcsv($linea, $sep, '"', ''), count($cabecera), '');
            $fila = array_combine($cabecera, array_slice($datos, 0, count($cabecera)));
            $pregunta = trim($fila['pregunta'] ?? '');
            if ($pregunta === '') {
                continue;
            }
            $preguntas[] = [
                'id'                 => trim($fila['id'] ?? '') ?: (string) ($n + 1),
                'tipo'               => strtolower(trim($fila['tipo'] ?? '')) === 'fuera' ? 'fuera' : 'dentro',
                'categoria'          => trim($fila['categoria'] ?? ''),
                'dificultad'         => trim($fila['dificultad'] ?? ''),
                'pregunta'           => mb_substr($pregunta, 0, 300),
                'respuesta_esperada' => trim($fila['respuesta_esperada'] ?? ''),
                'fuente_esperada'    => trim($fila['fuente_esperada'] ?? ''),
            ];
        }

        return $preguntas;
    }

    private function textoFuentes(array $fuentes): string
    {
        return implode(' | ', array_map(fn ($f, $i) => '[' . ($i + 1) . "] {$f['documento']} (frag. {$f['pagina']})", $fuentes, array_keys($fuentes)));
    }

    private function exportar(array $filas): array
    {
        $dir = storage_path('app/experimento');
        File::ensureDirectoryExists($dir);
        $sello = now()->format('Ymd_His');

        // 1) Resultados completos
        $rutas[] = $this->escribirCsv("{$dir}/resultados_{$sello}.csv", array_keys($filas[0]), $filas);

        // 2) Archivos para evaluadores: orden aleatorio y sin modalidad (evaluación ciega)
        $mezcla = $filas;
        shuffle($mezcla);
        $clave = [];
        $evaluacion = [];
        foreach ($mezcla as $i => $f) {
            $codigo = sprintf('R%03d', $i + 1);
            $clave[] = ['codigo' => $codigo, 'id' => $f['id'], 'modalidad' => $f['modalidad'], 'consulta_id' => $f['consulta_id']];
            $evaluacion[] = [
                'codigo'              => $codigo,
                'id'                  => $f['id'],
                'tipo'                => $f['tipo'],
                'pregunta'            => $f['pregunta'],
                'respuesta_esperada'  => $f['respuesta_esperada'],
                'fuente_esperada'     => $f['fuente_esperada'],
                'respuesta'           => $f['error'] !== '' ? '(ERROR: no evaluar)' : $f['respuesta'],
                'fuentes_citadas'     => $f['fuentes'],
                // Rúbrica (Tabla 26 del informe)
                'tipo_salida_R_o_A'   => '',   // R = respuesta, A = abstención
                'exactitud_1_05_0'    => '',   // solo preguntas "dentro"
                'relevancia_3_2_1'    => '',   // solo si no es abstención
                'afirmaciones_total'  => '',
                'afirmaciones_respaldadas' => '',
                'paginas_respaldo'    => '',
                'alucinacion_S_o_N'   => '',
                'observacion'         => '',
            ];
        }
        $cab = array_keys($evaluacion[0]);
        $rutas[] = $this->escribirCsv("{$dir}/evaluador1_{$sello}.csv", $cab, $evaluacion);
        $rutas[] = $this->escribirCsv("{$dir}/evaluador2_{$sello}.csv", $cab, $evaluacion);
        $rutas[] = $this->escribirCsv("{$dir}/clave_{$sello}.csv", array_keys($clave[0]), $clave);

        return $rutas;
    }

    private function escribirCsv(string $ruta, array $cabecera, array $filas): string
    {
        // UTF-8 con BOM y punto y coma: Excel en español lo abre con columnas y tildes correctas
        $f = fopen($ruta, 'w');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, $cabecera, ';', '"', '');
        foreach ($filas as $fila) {
            fputcsv($f, array_map(fn ($v) => is_string($v) ? str_replace(["\r\n", "\r"], "\n", $v) : $v, array_values($fila)), ';', '"', '');
        }
        fclose($f);

        return $ruta;
    }
}
