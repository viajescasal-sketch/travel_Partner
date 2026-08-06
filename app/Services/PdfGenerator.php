<?php

declare(strict_types=1);

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

final class PdfGenerator
{
    /**
     * Genera el PDF de una reserva y lo envia directo al navegador
     * (descarga o vista en linea).
     */
    public static function stream(array $reservation, bool $inline = true): void
    {
        $html = ConfirmationRenderer::html($reservation);
        $html = self::resolveLocalImagePaths($html);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('chroot', dirname(__DIR__, 2) . '/public');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        $filename = 'Confirmacion_' . sanitize_filename((string) ($reservation['folio'] ?? 'reserva')) . '.pdf';
        $dompdf->stream($filename, ['Attachment' => !$inline]);
    }

    /**
     * Convierte rutas de imagen tipo /assets/uploads/xxx.jpg (web) a rutas
     * de archivo absolutas en disco, que es lo que Dompdf necesita para
     * incrustar imagenes locales de forma confiable.
     */
    private static function resolveLocalImagePaths(string $html): string
    {
        $publicDir = dirname(__DIR__, 2) . '/public';

        return (string) preg_replace_callback(
            '/(src=")(\/[^"]+)(")/i',
            function (array $m) use ($publicDir) {
                $candidate = $publicDir . $m[2];
                if (is_file($candidate)) {
                    return $m[1] . $candidate . $m[3];
                }
                return $m[0];
            },
            $html
        );
    }
}
