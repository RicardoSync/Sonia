<?php
/**
 * Archivo: PdfHelper.php
 * Tipo: Helper (Utilidades comunes para documentos PDF con Dompdf)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Funciones reutilizables para los documentos PDF: logotipo embebido de la empresa,
 * fechas en formato latino, importe con letra en pesos mexicanos y el envío del PDF
 * al navegador con numeración de páginas.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

final class PdfHelper
{
    /**
     * Devuelve el logotipo de la empresa como data URI (o cadena vacía si no existe).
     *
     * @param string|null $rutaRelativa Ruta guardada en `empresa.ruta_logotipo`
     * @return string
     */
    public static function logoDataUri(?string $rutaRelativa): string
    {
        $raiz = realpath(__DIR__ . '/..') ?: (__DIR__ . '/..');
        $ruta = $raiz . '/' . ltrim((string) ($rutaRelativa ?: 'assets/img/logo.png'), '/');
        if (!is_file($ruta)) {
            $ruta = $raiz . '/assets/img/logo.png';
        }
        if (!is_file($ruta)) {
            return '';
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            return '';
        }
        $mime = mime_content_type($ruta) ?: 'image/png';
        return 'data:' . $mime . ';base64,' . base64_encode($contenido);
    }

    /**
     * Formatea una fecha YYYY-MM-DD como DD/MM/YYYY.
     */
    public static function fechaLatina(?string $fecha): string
    {
        $ts = $fecha ? strtotime($fecha) : false;
        return $ts !== false ? date('d/m/Y', $ts) : (string) $fecha;
    }

    /**
     * Formatea un monto como moneda: $1,234.56
     */
    public static function moneda(float $monto): string
    {
        return ($monto < 0 ? '-$' : '$') . number_format(abs($monto), 2);
    }

    /**
     * Convierte un monto a su expresión en pesos mexicanos.
     *
     * @return string Ej. "SON: MIL CIEN PESOS 00/100 M.N."
     */
    public static function numeroALetrasMXN(float $monto): string
    {
        $monto = round(max(0, $monto), 2);
        $entero = (int) floor($monto);
        $centavos = (int) round(($monto - $entero) * 100);

        if (class_exists('NumberFormatter')) {
            $fmt = new NumberFormatter('es_MX', NumberFormatter::SPELLOUT);
            $letras = mb_strtoupper((string) $fmt->format($entero), 'UTF-8');
            $letras = preg_replace('/\bUNO$/u', 'UN', $letras) ?? $letras;
            $moneda = ($entero === 1) ? 'PESO' : 'PESOS';
            return sprintf('SON: %s %s %02d/100 M.N.', $letras, $moneda, $centavos);
        }

        return sprintf('SON: $%s (%02d/100 M.N.)', number_format($entero, 0), $centavos);
    }

    /**
     * Renderiza el HTML con Dompdf (carta vertical) y lo envía al navegador.
     *
     * @param string $html          Documento HTML completo
     * @param string $nombreArchivo Nombre sugerido del archivo .pdf
     * @param bool   $descargar     true = descarga, false = abrir en el navegador
     * @return never
     */
    public static function enviar(string $html, string $nombreArchivo, bool $descargar = false): never
    {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        $dompdf->getCanvas()->page_text(
            500,
            760,
            'Página {PAGE_NUM} de {PAGE_COUNT}',
            $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal'),
            8,
            [0.42, 0.45, 0.50]
        );

        // Quitar cabeceras CSP de HTML para permitir el visor nativo de PDF
        header_remove('Content-Security-Policy');
        header_remove('X-XSS-Protection');

        $dompdf->stream($nombreArchivo, ['Attachment' => $descargar]);
        exit;
    }
}
