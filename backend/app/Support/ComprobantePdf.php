<?php

namespace App\Support;

class ComprobantePdf
{
    public static function generar(array $lineas): string
    {
        $paginas = array_chunk($lineas, 39);
        $objetos = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>'];
        $hijas = [];
        foreach ($paginas as $i => $pagina) {
            $id = 4 + $i * 2;
            $hijas[] = $id.' 0 R';
            $contenido = "BT /F1 12 Tf 16 TL 48 780 Td\n";
            foreach ($pagina as $linea) {
                $texto = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', str_replace(["\r", "\n"], ' ', $linea)) ?: ' ';
                $contenido .= '('.strtr($texto, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']).") Tj T*\n";
            }
            $contenido .= 'ET';
            $objetos[$id] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.($id + 1).' 0 R >>';
            $objetos[$id + 1] = '<< /Length '.strlen($contenido)." >>\nstream\n".$contenido."\nendstream";
        }
        $objetos[2] = '<< /Type /Pages /Kids ['.implode(' ', $hijas).'] /Count '.count($paginas).' >>';
        ksort($objetos);
        $pdf = "%PDF-1.4\n";
        $offsets = "0000000000 65535 f \n";
        foreach ($objetos as $id => $objeto) {
            $offsets .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "$id 0 obj\n$objeto\nendobj\n";
        }
        $xref = strlen($pdf);
        $tamano = count($objetos) + 1;

        return $pdf."xref\n0 $tamano\n".$offsets."trailer\n<< /Size $tamano /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }
}
