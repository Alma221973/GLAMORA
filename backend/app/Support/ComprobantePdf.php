<?php

namespace App\Support;

use App\Actions\GestionarComercio;
use App\Models\Nomina;
use App\Models\Venta;

class ComprobantePdf
{
    public static function generar(array $lineas): string
    {
        $paginas = array_chunk($lineas, 39);
        $contenidos = [];
        foreach ($paginas as $pagina) {
            $contenido = "BT /F1 12 Tf 16 TL 48 780 Td\n";
            foreach ($pagina as $linea) {
                $contenido .= '('.self::escapar($linea).") Tj T*\n";
            }
            $contenidos[] = $contenido.'ET';
        }

        return self::documento($contenidos);
    }

    private static function escapar(string $linea): string
    {
        $texto = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', str_replace(["\r", "\n"], ' ', $linea));
        return strtr((string) $texto, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
    }

    private static function texto(int $x, int $y, string $valor, int $tamano = 11, int $fuente = 1): string
    {
        return "BT /F$fuente $tamano Tf $x $y Td (".self::escapar($valor).") Tj ET\n";
    }

    public static function factura(Venta $venta): string
    {
        $filas = [];
        foreach ($venta->detalles as $linea) {
            $importe = GestionarComercio::importe($linea->cantidad * GestionarComercio::centavos($linea->precio_unitario));
            foreach (mb_str_split($linea->nombre_acordado, 26) as $i => $nombre) {
                $filas[] = $i ? [$nombre] : [$nombre, $linea->cantidad, $linea->precio_unitario, $importe];
            }
        }
        foreach ($venta->pagos as $pago) {
            $filas[] = [ucfirst($pago->tipo).' · '.str_replace('_', ' ', $pago->metodo), null, null, $pago->monto];
        }

        $paginas = array_chunk($filas, 15);
        $contenido = [];
        $fecha = $venta->vendida_at->timezone('America/Tegucigalpa')->format('d/m/Y   ·   H:i');
        $origen = $venta->pedido_id ? 'Retiro en el salón' : ($venta->reservacion_id ? 'Cita en el salón' : 'Compra presencial');
        $pagada = $venta->estado === 'finalizada';
        foreach ($paginas as $i => $pagina) {
            $pdf = self::cabecera('Factura', 449);
            $pdf .= ".757 .604 .318 rg 0 698 595 4 re f\n.286 .227 .161 rg\n"
                .self::texto(44, 659, $origen, 21, 2).self::texto(45, 636, $fecha.'   ·   Honduras', 10);
            $pdf .= ($pagada ? ".984 .961 .906 rg " : ".98 .87 .87 rg ")."452 638 98 30 re f\n"
                .".23 .20 .17 rg\n".self::texto(475, 649, $pagada ? 'PAGADA' : 'ANULADA', 10, 3);
            $pdf .= ".969 .941 .878 rg 34 581 527 32 re f\n.286 .227 .161 rg\n"
                .self::texto(45, 593, 'CONCEPTO', 9, 3).self::texto(286, 593, 'CANT.', 9, 3)
                .self::texto(348, 593, 'PRECIO', 9, 3).self::texto(460, 593, 'IMPORTE', 9, 3);
            $y = 556;
            foreach ($pagina as $fila) {
                if (isset($fila[3]) && !isset($fila[1])) {
                    $pdf .= ".99 .98 .96 rg 34 ".($y-8)." 527 24 re f\n.286 .227 .161 rg\n";
                }
                $pdf .= self::texto(45, $y, $fila[0], 10);
                if (isset($fila[1])) {
                    $pdf .= self::texto(286, $y, $fila[1], 10).self::texto(348, $y, 'L '.$fila[2], 10);
                }
                if (isset($fila[3])) {
                    $pdf .= self::texto(460, $y, 'L '.$fila[3], 10, 3);
                }
                $y -= 25;
            }
            if ($i === array_key_last($paginas)) {
                $pdf .= ".286 .227 .161 rg 34 ".($y-55)." 527 48 re f\n1 1 1 rg\n"
                    .self::texto(48, $y-37, $pagada ? 'Total pagado' : 'Importe anulado', 16, 2)
                    .self::texto(405, $y-37, 'L '.$venta->total, 16, 3);
            }
            $contenido[] = $pdf.".286 .227 .161 rg\n".self::texto(44, 82, 'Gracias por elegir GLAMORA', 19, 2)
                .self::texto(45, 58, 'S A L Ó N   D E   B E L L E Z A', 9)
                .self::texto(510, 58, ($i+1).' / '.count($paginas), 10);
        }

        return self::documento($contenido);
    }

    private static function cabecera(string $titulo, int $x): string
    {
        $pdf = ".984 .961 .906 rg 0 702 595 140 re f\n";
        // Hojas del logotipo en trazos vectoriales.
        $pdf .= "q 1.45 0 0 -1.45 42 794 cm .27 .20 .13 RG 1.3 w 16 29 m 16 14 l 16 21 m 9 21 5 17 4 10 c 11 11 15 14 16 21 c 23 21 27 17 28 10 c 21 11 17 14 16 21 c 16 16 m 11 12 11 8 16 3 c 21 8 21 12 16 16 c S Q\n";
        $pdf .= ".27 .20 .13 rg\n".self::texto(97, 773, 'G L A M O R A', 23, 2)
            .self::texto(99, 754, 'S A L Ó N   D E   B E L L E Z A', 8)
            .self::texto($x, 760, $titulo, 30, 2);
        return $pdf;
    }

    public static function nomina(Nomina $nomina): string
    {
        $sinSaldo = $nomina->estado === 'sin_saldo';
        $pdf = self::cabecera('Comprobante de nómina', 258);
        $pdf .= ".757 .604 .318 rg 0 698 595 4 re f\n.286 .227 .161 rg\n";
        $y = 665;
        foreach (mb_str_split($nomina->empleado->nombre, 36) as $nombre) {
            $pdf .= self::texto(44, $y, $nombre, 20, 2);
            $y -= 23;
        }
        $periodo = $nomina->periodo->fecha_inicio->format('d/m/Y').' – '.$nomina->periodo->fecha_fin->format('d/m/Y');
        $pdf .= self::texto(45, $y, $nomina->referencia().'   ·   Período '.$periodo, 10);
        $pdf .= ".984 .961 .906 rg 423 645 136 28 re f\n.286 .227 .161 rg\n"
            .self::texto(433, 655, $sinSaldo ? 'CERRADA SIN SALDO' : 'PAGADA', 10, 3);
        $y = min($y - 28, 593);
        $pdf .= ".969 .941 .878 rg 34 ".($y - 12)." 527 30 re f\n.286 .227 .161 rg\n"
            .self::texto(45, $y, 'CONCEPTO', 9, 3).self::texto(445, $y, 'IMPORTE', 9, 3);
        foreach ([
            'Salario base' => $nomina->salario_base,
            'Base comisionable' => $nomina->base_comisionable,
            'Comisión ('.$nomina->porcentaje_comision.' %)' => $nomina->comision,
            'Deducciones' => $nomina->deducciones,
        ] as $concepto => $monto) {
            $y -= 28;
            $pdf .= self::texto(45, $y, $concepto).self::texto(445, $y, 'L '.$monto, 11, 3);
        }
        $y -= 58;
        $pdf .= ".286 .227 .161 rg 34 ".($y - 16)." 527 44 re f\n1 1 1 rg\n"
            .self::texto(48, $y, 'Total neto', 16, 2)
            .self::texto(405, $y, 'L '.$nomina->total_neto, 16, 3)
            .".286 .227 .161 rg\n";
        $nota = $sinSaldo ? $nomina->explicacionSinSaldo() : ($nomina->motivo_deduccion ? 'Motivo de deducción: '.$nomina->motivo_deduccion : '');
        foreach (mb_str_split($nota, 77) as $renglon) {
            $y -= 21;
            $pdf .= self::texto(45, $y, $renglon, 10);
        }
        if ($nomina->pagado_at) {
            $fecha = $nomina->pagado_at->timezone('America/Tegucigalpa')->format('d/m/Y · H:i');
            $pdf .= self::texto(45, $y - 26, 'Pago registrado el '.$fecha.' · Honduras', 10);
        }

        return self::documento([$pdf]);
    }

    private static function documento(array $paginas): string
    {
        $objetos = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>'];
        $hijas = [];
        foreach ($paginas as $i => $pagina) {
            $id = 4 + $i * 2;
            $hijas[] = $id.' 0 R';
            $contenido = $pagina;
            $objetos[$id] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 << /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >> /F3 << /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >> >> >> /Contents '.($id + 1).' 0 R >>';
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
