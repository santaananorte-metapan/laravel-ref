<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExport
{
    /** Tope de filas por exportación (evita agotar memoria con tablas enormes). */
    public const MAX_FILAS = 25000;

    /**
     * Genera un .xlsx descargable a partir de encabezados y filas (arrays).
     *
     * @param string[] $headers  Títulos de columna.
     * @param iterable $rows      Cada fila es un array de valores en el mismo orden.
     * @param int|null $total    Total de resultados; si supera MAX_FILAS se avisa en la última fila.
     */
    public static function fromRows(array $headers, iterable $rows, string $sheetTitle, string $fileName, ?int $total = null): StreamedResponse
    {
        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($sheetTitle, 0, 31));

        // Encabezados
        $sheet->fromArray($headers, null, 'A1');

        $ultimaCol = Coordinate::stringFromColumnIndex(count($headers));
        $rangoHead = "A1:{$ultimaCol}1";
        $sheet->getStyle($rangoHead)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle($rangoHead)->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0A53BE');
        $sheet->getStyle($rangoHead)->getAlignment()->setVertical('center');

        // Filas
        $fila = 2;
        foreach ($rows as $row) {
            $sheet->fromArray(array_values($row), null, 'A' . $fila, true);
            $fila++;
        }

        if ($total !== null && $total > self::MAX_FILAS) {
            $aviso = 'AVISO: listado incompleto. Se exportaron ' . number_format(self::MAX_FILAS)
                . ' de ' . number_format($total) . ' registros. Use los filtros para acotar.';
            $sheet->setCellValue('A' . ($fila + 1), $aviso);
            $sheet->getStyle('A' . ($fila + 1))->getFont()->setBold(true)->getColor()->setARGB('FFC00000');
        }

        // Ancho de columnas y filtros
        for ($c = 1; $c <= count($headers); $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }
        $sheet->setAutoFilter($rangoHead);
        $sheet->freezePane('A2');

        $writer = new Xlsx($spreadsheet);

        return new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        }, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
