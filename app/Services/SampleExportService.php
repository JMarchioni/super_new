<?php

namespace App\Services;

use App\Models\SampleExecution;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SampleExportService
{
    /**
     * Genera un archivo Excel con los registros seleccionados de una ejecución.
     *
     * @param  SampleExecution  $execution
     * @return string  Ruta del archivo generado
     */
    public function export(SampleExecution $execution): string
    {
        $execution->load([
            'samplingProcess',
            'formula',
            'variables',
            'rubros.rubro',
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Muestra Seleccionada');

        // ── Headers ─────────────────────────────────────────
        $headers = [
            'A' => 'Correlativo',
            'B' => 'Cod. SdEP',
            'C' => 'Rubro',
            'D' => 'N° Rubro',
            'E' => 'C.COSTO',
            'F' => 'EGRESO / INGRESO',
            'G' => 'FECHA COMP.',
            'H' => 'DETALLE',
            'I' => 'POSICIÓN PRESUPUESTARIA',
            'J' => 'MONTO',
            'K' => 'FORMA DE PAGO',
            'L' => 'N° Factura/BH/boleta',
            'M' => 'Fecha Factura/BH/boleta',
            'N' => 'NOMBRE PROVEEDOR',
            'O' => 'Fondo',
            'P' => 'Clasificación',
            'Q' => 'Tipo de Gasto',
            'R' => 'Orden Aleatorio',
            'S' => 'Valor Aleatorio',
            'T' => 'Criterio Selección',
        ];

        // Título del reporte
        $period = $execution->samplingProcess->period_label ?? '';
        $sheet->setCellValue('A1', "Muestra Seleccionada - {$period} - Ejecución #{$execution->execution_number}");
        $sheet->mergeCells('A1:T1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        // Info de la ejecución
        $sheet->setCellValue('A2', "Seed: {$execution->seed} | Fórmula: {$execution->formula->name} | Umbral extremos: ±" . number_format($execution->extreme_threshold, 0, ',', '.'));
        $sheet->mergeCells('A2:T2');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        // Variables usadas
        $varsText = $execution->variables->map(fn ($v) => "{$v->symbol}={$v->value}")->implode(' | ');
        $sheet->setCellValue('A3', "Variables: {$varsText}");
        $sheet->mergeCells('A3:T3');
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10);

        // Headers en fila 5
        $headerRow = 5;
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}{$headerRow}", $label);
        }

        // Estilo headers
        $lastCol = 'T';
        $headerRange = "A{$headerRow}:{$lastCol}{$headerRow}";
        $sheet->getStyle($headerRange)->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2D5F8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        // ── Datos ───────────────────────────────────────────
        $records = $execution->records()
            ->where('is_selected', true)
            ->with(['expenseRecord.rubro'])
            ->orderBy('rubro_id')
            ->orderBy('random_order')
            ->get();

        $dataRow = $headerRow + 1;

        foreach ($records as $rec) {
            $expense = $rec->expenseRecord;
            $rawData = $expense->raw_data ?? [];

            $criteriaLabel = match ($rec->selection_criteria) {
                'random'  => 'C1 - Aleatorio',
                'extreme' => 'C2 - Extremo',
                'both'    => 'C1+C2 - Ambos',
                default   => '-',
            };

            $sheet->setCellValue("A{$dataRow}", $expense->correlative);
            $sheet->setCellValue("B{$dataRow}", $expense->cod_sdep);
            $sheet->setCellValue("C{$dataRow}", $expense->rubro->name ?? '');
            $sheet->setCellValue("D{$dataRow}", $rawData['n_rubro'] ?? '');
            $sheet->setCellValue("E{$dataRow}", $rawData['c_costo'] ?? '');
            $sheet->setCellValue("F{$dataRow}", $expense->egreso_ingreso);
            $sheet->setCellValue("G{$dataRow}", $expense->fecha_comp?->format('d/m/Y'));
            $sheet->setCellValue("H{$dataRow}", $expense->detalle);
            $sheet->setCellValue("I{$dataRow}", $rawData['posicion_presupuestaria'] ?? '');
            $sheet->setCellValue("J{$dataRow}", $expense->monto);
            $sheet->setCellValue("K{$dataRow}", $rawData['forma_pago'] ?? '');
            $sheet->setCellValue("L{$dataRow}", $rawData['n_factura'] ?? '');
            $sheet->setCellValue("M{$dataRow}", $rawData['fecha_factura'] ?? '');
            $sheet->setCellValue("N{$dataRow}", $expense->nombre_proveedor);
            $sheet->setCellValue("O{$dataRow}", $rawData['fondo'] ?? '');
            $sheet->setCellValue("P{$dataRow}", $rawData['clasificacion'] ?? '');
            $sheet->setCellValue("Q{$dataRow}", $rawData['tipo_gasto'] ?? '');
            $sheet->setCellValue("R{$dataRow}", $rec->random_order);
            $sheet->setCellValue("S{$dataRow}", round($rec->random_value, 6));
            $sheet->setCellValue("T{$dataRow}", $criteriaLabel);

            // Color de fondo según criterio
            $bgColor = match ($rec->selection_criteria) {
                'extreme' => 'FFF2CC',  // Amarillo suave
                'both'    => 'D5F5E3',  // Verde suave
                default   => null,
            };

            if ($bgColor) {
                $sheet->getStyle("A{$dataRow}:{$lastCol}{$dataRow}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB($bgColor);
            }

            $dataRow++;
        }

        // Bordes en los datos
        $lastDataRow = $dataRow - 1;
        if ($lastDataRow >= $headerRow + 1) {
            $dataRange = "A" . ($headerRow + 1) . ":{$lastCol}{$lastDataRow}";
            $sheet->getStyle($dataRange)->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                'font'    => ['size' => 9],
            ]);

            // Formato de monto como número
            $sheet->getStyle("J" . ($headerRow + 1) . ":J{$lastDataRow}")
                ->getNumberFormat()
                ->setFormatCode('#,##0');
        }

        // Autofit columnas
        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Guardar
        $filename = "muestra_{$period}_ejecucion_{$execution->execution_number}.xlsx";
        $filename = str_replace(' ', '_', $filename);
        $path = storage_path("app/private/exports/{$filename}");

        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($path);

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $path;
    }
}
