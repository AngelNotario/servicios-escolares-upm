<?php

namespace App\Core\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

/**
 * PDF de una página escrito en código (sin dependencias nuevas): texto en Helvetica con acentos
 * (WinAnsiEncoding) y un código QR vectorial. Suficiente para constancias con verificación.
 *
 * El QR usa bacon/bacon-qr-code, que ya instala Laravel Fortify para la verificación en dos pasos.
 */
class PdfSimple
{
    /** @var list<string> */
    private array $operaciones = [];

    public function texto(float $x, float $y, string $texto, int $tamano = 11, bool $negrita = false): self
    {
        $fuente = $negrita ? 'F2' : 'F1';
        $this->operaciones[] = sprintf('BT /%s %d Tf %.2F %.2F Td (%s) Tj ET', $fuente, $tamano, $x, $y, $this->escapar($texto));

        return $this;
    }

    /**
     * Párrafo con ajuste de línea aproximado (ancho medio de Helvetica ≈ 0.5 del tamaño).
     */
    public function parrafo(float $x, float $y, float $ancho, string $texto, int $tamano = 11, float $interlineado = 1.45): float
    {
        $porLinea = max(10, (int) floor($ancho / ($tamano * 0.5)));
        foreach (explode("\n", wordwrap($texto, $porLinea, "\n", true)) as $linea) {
            $this->texto($x, $y, $linea, $tamano);
            $y -= $tamano * $interlineado;
        }

        return $y;
    }

    public function linea(float $x1, float $y1, float $x2, float $y2, float $grosor = 0.8): self
    {
        $this->operaciones[] = sprintf('%.2F w %.2F %.2F m %.2F %.2F l S', $grosor, $x1, $y1, $x2, $y2);

        return $this;
    }

    /**
     * Código QR con su esquina inferior izquierda en (x, y) y el lado indicado en puntos.
     */
    public function qr(string $contenido, float $x, float $y, float $lado): self
    {
        // Sin ECI (codificación por omisión): los lectores de los teléfonos lo leen mejor; la URL es ASCII.
        $matriz = Encoder::encode($contenido, ErrorCorrectionLevel::M())->getMatrix();
        $n = $matriz->getWidth();
        $modulo = $lado / ($n + 8);   // 4 módulos de margen por lado
        $rectangulos = [];
        for ($fila = 0; $fila < $n; $fila++) {
            for ($col = 0; $col < $n; $col++) {
                if ($matriz->get($col, $fila) === 1) {
                    $rectangulos[] = sprintf('%.3F %.3F %.3F %.3F re', $x + ($col + 4) * $modulo, $y + $lado - ($fila + 5) * $modulo, $modulo, $modulo);
                }
            }
        }
        $this->operaciones[] = '0 g '.implode(' ', $rectangulos).' f';

        return $this;
    }

    public function generar(): string
    {
        $contenido = implode("\n", $this->operaciones);
        $objetos = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>',
            '<< /Length '.strlen($contenido)." >>\nstream\n{$contenido}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $pdf = "%PDF-1.4\n";
        $desplazamientos = [];
        foreach ($objetos as $k => $objeto) {
            $desplazamientos[] = strlen($pdf);
            $pdf .= ($k + 1)." 0 obj\n{$objeto}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objetos) + 1)."\n0000000000 65535 f \n";
        foreach ($desplazamientos as $d) {
            $pdf .= sprintf("%010d 00000 n \n", $d);
        }

        return $pdf.'trailer << /Size '.(count($objetos) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    private function escapar(string $texto): string
    {
        $ansi = iconv('UTF-8', 'Windows-1252//TRANSLIT', $texto);

        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $ansi === false ? $texto : $ansi);
    }
}
