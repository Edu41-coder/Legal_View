<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\View;
use Dompdf\Dompdf;
use Dompdf\Options;

final class PdfExporter
{
    /** @param string $html Contenido ya limpiado con HtmlCleaner. */
    public static function render(string $title, string $html, ?string $sourceUrl): string
    {
        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $options->setTempDir(sys_get_temp_dir());
        $options->setFontCache(sys_get_temp_dir());

        $source = $sourceUrl === null ? '' : '<p class="source">Fuente: ' . View::e($sourceUrl) . '</p>';
        $pdf = new Dompdf($options);
        $pdf->loadHtml(
            '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>' . View::e($title) . '</title><style>'
            . '@page{margin:2cm} body{font-size:11pt;line-height:1.4} h1{font-size:17pt} h2{font-size:14pt}'
            . ' h3,h4,h5,h6{font-size:12pt} .source{font-size:8pt;color:#555;word-wrap:break-word}'
            . ' table{border-collapse:collapse;width:100%} td,th{border:1px solid #999;padding:3pt}'
            . '</style></head><body><h1>' . View::e($title) . "</h1>$source$html</body></html>",
            'UTF-8'
        );
        $pdf->setPaper('A4');
        $pdf->render();

        return (string) $pdf->output();
    }
}
