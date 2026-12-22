<?php

namespace App\Services;

use RuntimeException;

/**
 * Procesamiento documental: extrae el texto de un PDF o DOCX y lo divide
 * en fragmentos que forman la base de conocimiento del asistente RAG.
 *
 * - DOCX: se lee word/document.xml con ZipArchive (sin librerías externas).
 * - PDF: se usa smalot/pdfparser (composer require smalot/pdfparser).
 *   Los PDF escaneados (solo imágenes) no tienen texto y no se pueden procesar.
 */
class ProcesadorDocumentos
{
    // Tamaño aproximado de cada fragmento, en caracteres
    private const MINIMO = 300;
    private const MAXIMO = 1200;

    /**
     * Devuelve la lista de fragmentos (strings) del archivo indicado.
     */
    public function fragmentosDeArchivo(string $rutaAbsoluta, string $extension): array
    {
        $parrafos = match (strtolower($extension)) {
            'docx'  => $this->parrafosDocx($rutaAbsoluta),
            'pdf'   => $this->parrafosPdf($rutaAbsoluta),
            default => throw new RuntimeException("Formato no soportado: {$extension}"),
        };

        return $this->agrupar($parrafos);
    }

    /**
     * Fragmentos a partir de texto pegado manualmente (párrafos separados por una línea en blanco).
     */
    public function fragmentosDeTexto(?string $texto): array
    {
        $texto = trim($this->utf8Valido((string) $texto));
        if ($texto === '') {
            return [];
        }

        return $this->agrupar(preg_split('/\n\s*\n/u', $texto) ?: [$texto]);
    }

    private function parrafosDocx(string $ruta): array
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new RuntimeException('La extensión zip de PHP no está habilitada (extension=zip en php.ini).');
        }

        $zip = new \ZipArchive();
        if ($zip->open($ruta) !== true) {
            throw new RuntimeException('No se pudo abrir el archivo DOCX.');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false || $xml === '') {
            throw new RuntimeException('El archivo DOCX no tiene el contenido esperado.');
        }

        $dom = new \DOMDocument();
        // LIBXML_NONET: nunca descargar recursos externos al leer el XML
        if (!@$dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw new RuntimeException('No se pudo leer el contenido del DOCX.');
        }

        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $parrafos = [];
        foreach ($xp->query('//w:body//w:p') as $p) {
            $texto = '';
            foreach ($xp->query('.//w:t | .//w:tab | .//w:br', $p) as $nodo) {
                $texto .= match ($nodo->localName) {
                    't'     => $nodo->textContent,
                    'tab'   => ' ',
                    default => "\n",
                };
            }
            $parrafos[] = $texto;
        }

        return $parrafos;
    }

    private function parrafosPdf(string $ruta): array
    {
        if (!class_exists(\Smalot\PdfParser\Parser::class)) {
            throw new RuntimeException('Falta la librería para leer PDF. Ejecuta: composer require smalot/pdfparser');
        }

        try {
            $pdf = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo leer el PDF: ' . $e->getMessage(), 0, $e);
        }

        $parrafos = [];
        foreach ($pdf->getPages() as $pagina) {
            $texto = $this->utf8Valido(str_replace("\r", '', (string) $pagina->getText()));
            if (trim($texto) === '') {
                continue;   // página sin texto (imagen escaneada)
            }
            // Une palabras cortadas con guion al final de línea
            $texto = preg_replace('/(\p{L})-\n(\p{L})/u', '$1$2', $texto) ?? $texto;

            // Si el PDF separa los párrafos con líneas en blanco, se usan esos bloques;
            // si no (lo más común), se reconstruyen los párrafos a partir de las líneas.
            $bloques = preg_split('/\n\s*\n/u', $texto) ?: [$texto];
            if (count($bloques) < 3) {
                $bloques = $this->parrafosPorLineas($texto);
            }
            foreach ($bloques as $bloque) {
                // Dentro de un párrafo, los saltos de línea del PDF son solo cortes visuales
                $parrafos[] = preg_replace('/\s*\n\s*/u', ' ', $bloque) ?? $bloque;
            }
        }

        return $parrafos;
    }

    /**
     * Algunos PDF entregan bytes que no son UTF-8 válido (fuentes con codificación propia).
     * Con ellos las expresiones regulares /u devuelven null, así que se limpian antes.
     */
    private function utf8Valido(string $texto): string
    {
        if (mb_check_encoding($texto, 'UTF-8')) {
            return $texto;
        }
        $limpio = @iconv('UTF-8', 'UTF-8//IGNORE', $texto);
        if ($limpio === false || !mb_check_encoding($limpio, 'UTF-8')) {
            $limpio = mb_convert_encoding($texto, 'UTF-8', 'UTF-8');
        }
        return $limpio;
    }

    /**
     * Reconstruye párrafos cuando el PDF entrega una línea por renglón:
     * termina un párrafo la línea corta que acaba en punto, dos puntos o signo de cierre,
     * y se aíslan los títulos numerados ("3. Arquitectura distribuida").
     */
    private function parrafosPorLineas(string $texto): array
    {
        // Se descartan las líneas vacías y las que solo tienen el número de página
        $lineas = array_values(array_filter(array_map('trim', explode("\n", $texto)),
            fn ($l) => $l !== '' && !preg_match('/^(p[aá]g(ina)?\.?\s*)?\d{1,3}$/iu', $l)));
        if (empty($lineas)) {
            return [];
        }

        $largos = array_map('mb_strlen', $lineas);
        sort($largos);
        $tipico = max(40, $largos[(int) floor(count($largos) * 0.75)]);   // ancho de un renglón lleno

        $esTitulo = fn ($l) => mb_strlen($l) <= 80
            && preg_match('/^(\d+(\.\d+)*\.?|[IVX]+\.)\s+\p{Lu}/u', $l)
            && !preg_match('/[\.;,]$/u', $l);

        $parrafos = [];
        $actual = '';
        foreach ($lineas as $linea) {
            if ($esTitulo($linea)) {
                if ($actual !== '') {
                    $parrafos[] = $actual;
                }
                $parrafos[] = $linea;
                $actual = '';
                continue;
            }
            $actual = $actual === '' ? $linea : $actual . "\n" . $linea;
            $corta = mb_strlen($linea) < $tipico * 0.8;
            if ($corta && preg_match('/[\.\:\?\!»\)]$/u', $linea)) {
                $parrafos[] = $actual;
                $actual = '';
            }
        }
        if ($actual !== '') {
            $parrafos[] = $actual;
        }

        return $parrafos;
    }

    /**
     * Limpia los párrafos y los agrupa en fragmentos de tamaño parecido:
     * los párrafos cortos se unen y los muy largos se cortan por oraciones.
     */
    private function agrupar(array $parrafos): array
    {
        $fragmentos = [];
        $actual = '';

        foreach ($parrafos as $parrafo) {
            $parrafo = $this->limpiar($parrafo);
            if (mb_strlen($parrafo) < 3) {
                continue;
            }

            foreach ($this->cortarLargo($parrafo) as $pieza) {
                // Solo se cierra el fragmento si ya tiene un tamaño razonable
                if (mb_strlen($actual) >= self::MINIMO / 2 && mb_strlen($actual) + mb_strlen($pieza) + 1 > self::MAXIMO) {
                    $fragmentos[] = $actual;
                    $actual = '';
                }
                $actual = $actual === '' ? $pieza : $actual . "\n" . $pieza;

                if (mb_strlen($actual) >= self::MINIMO) {
                    $fragmentos[] = $actual;
                    $actual = '';
                }
            }
        }

        if ($actual !== '') {
            // Un resto muy corto se une al fragmento anterior
            if ($fragmentos && mb_strlen($actual) < self::MINIMO / 2) {
                $fragmentos[count($fragmentos) - 1] .= "\n" . $actual;
            } else {
                $fragmentos[] = $actual;
            }
        }

        return $fragmentos;
    }

    private function cortarLargo(string $texto): array
    {
        if (mb_strlen($texto) <= self::MAXIMO) {
            return [$texto];
        }

        $piezas = [];
        $actual = '';
        foreach (preg_split('/(?<=[\.\?\!;:])\s+/u', $texto) as $oracion) {
            // Oración más larga que el máximo: se corta en trozos fijos
            while (mb_strlen($oracion) > self::MAXIMO) {
                $piezas[] = mb_substr($oracion, 0, self::MAXIMO);
                $oracion = mb_substr($oracion, self::MAXIMO);
            }
            if ($actual !== '' && mb_strlen($actual) + mb_strlen($oracion) + 1 > self::MAXIMO) {
                $piezas[] = $actual;
                $actual = '';
            }
            $actual = $actual === '' ? $oracion : $actual . ' ' . $oracion;
        }
        if ($actual !== '') {
            $piezas[] = $actual;
        }

        return $piezas;
    }

    private function limpiar(string $texto): string
    {
        if (!mb_check_encoding($texto, 'UTF-8')) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1');
        }
        $texto = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $texto) ?? $texto;
        $texto = preg_replace('/[ \t\x{00A0}]+/u', ' ', $texto) ?? $texto;
        $texto = preg_replace('/ *\n */u', "\n", $texto) ?? $texto;

        return trim($texto);
    }
}
