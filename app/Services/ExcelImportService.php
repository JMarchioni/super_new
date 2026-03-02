<?php

namespace App\Services;

use App\Models\ExpectedColumn;
use App\Models\ExpenseRecord;
use App\Models\Rubro;
use App\Models\SamplingProcess;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class ExcelImportService
{
    /**
     * Importa un archivo Excel para un proceso de muestreo.
     */
    public function import(
        SamplingProcess $process,
        UploadedFile $file,
        string $sheetName,
        int $headerRow = 10,
        int $dataStartRow = 11
    ): array {
        // Extender tiempo de ejecución para archivos grandes
        set_time_limit(300);

        // 1. Guardar archivo
        $path = $file->store('excel-uploads', 'local');

        $process->update([
            'original_filename' => $file->getClientOriginalName(),
            'file_path'         => $path,
        ]);

        // 2. Obtener cantidad de columnas esperadas para limitar lectura
        $expectedColumns = ExpectedColumn::active()->ordered()->get();
        $maxColumn = $expectedColumns->max('position'); // Solo leer hasta la columna 15

        // 3. Leer Excel con filtro de columnas (solo A-O, no los desgloses)
        $fullPath = Storage::disk('local')->path($path);

        $reader = IOFactory::createReaderForFile($fullPath);
        $reader->setReadDataOnly(true); // No leer estilos ni formato
        $reader->setLoadSheetsOnly($sheetName); // Solo la hoja que necesitamos

        // Filtro: solo leer hasta la columna máxima esperada
        $columnFilter = new ColumnReadFilter($maxColumn);
        $reader->setReadFilter($columnFilter);

        $spreadsheet = $reader->load($fullPath);
        $sheet = $spreadsheet->getSheetByName($sheetName);

        if (!$sheet) {
            return [
                'success'       => false,
                'message'       => "No se encontró la hoja '{$sheetName}' en el archivo.",
                'total_records' => 0,
            ];
        }

        // 4. Validar columnas
        $validation = $this->validateColumns($sheet, $headerRow, $expectedColumns);
        if (!$validation['success']) {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
            return $validation;
        }

        $columnMap = $validation['column_map'];

        // 5. Validar orden por N° Rubro
        $highestRow = $sheet->getHighestRow();
        $orderValidation = $this->validateRubroOrder($sheet, $columnMap, $dataStartRow, $highestRow);
        if (!$orderValidation['success']) {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
            return $orderValidation;
        }

        // 6. Importar registros
        $result = DB::transaction(function () use ($process, $sheet, $columnMap, $dataStartRow, $highestRow) {
            // Limpiar registros previos
            $process->expenseRecords()->delete();

            $rubros = Rubro::active()->pluck('id', 'number')->toArray();
            $correlative = 0;
            $records = [];

            for ($row = $dataStartRow; $row <= $highestRow; $row++) {
                // Leer solo las columnas que necesitamos
                $rowData = [];
                foreach ($columnMap as $internalKey => $colIndex) {
                    $cellCoordinate = Coordinate::stringFromColumnIndex($colIndex) . $row;
                    $cellValue = trim((string) $sheet->getCell($cellCoordinate)->getValue());
                    $rowData[$internalKey] = $cellValue;
                }

                // Saltar filas vacías
                if (empty($rowData['monto']) && empty($rowData['egreso_ingreso'])) {
                    continue;
                }

                $rubroNumber = (int) ($rowData['n_rubro'] ?? 0);
                $rubroId = $rubros[$rubroNumber] ?? null;

                if (!$rubroId) {
                    continue;
                }

                $correlative++;
                $monto = is_numeric($rowData['monto']) ? $rowData['monto'] : 0;
                $egresoIngreso = $rowData['egreso_ingreso'] ?? null;

                $codSdep = ExpenseRecord::buildCodSdep($correlative, $egresoIngreso, $monto);

                // Parsear fecha
                $fechaComp = null;
                if (!empty($rowData['fecha_comp'])) {
                    try {
                        if (is_numeric($rowData['fecha_comp'])) {
                            $fechaComp = ExcelDate::excelToDateTimeObject($rowData['fecha_comp']);
                        } else {
                            $fechaComp = new \DateTime($rowData['fecha_comp']);
                        }
                    } catch (\Throwable $e) {
                        $fechaComp = null;
                    }
                }

                $records[] = [
                    'sampling_process_id' => $process->id,
                    'rubro_id'            => $rubroId,
                    'correlative'         => $correlative,
                    'cod_sdep'            => $codSdep,
                    'egreso_ingreso'      => $egresoIngreso,
                    'monto'               => $monto,
                    'detalle'             => $rowData['detalle'] ?? null,
                    'fecha_comp'          => $fechaComp?->format('Y-m-d'),
                    'nombre_proveedor'    => trim($rowData['nombre_proveedor'] ?? ''),
                    'raw_data'            => json_encode($rowData),
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ];

                // Insertar cada 1000 registros para no acumular memoria
                if (count($records) >= 1000) {
                    ExpenseRecord::insert($records);
                    $records = [];
                }
            }

            // Insertar los que queden
            if (!empty($records)) {
                ExpenseRecord::insert($records);
            }

            $process->update([
                'total_records' => $correlative,
                'status'        => SamplingProcess::STATUS_LOADED,
            ]);

            return [
                'success'       => true,
                'message'       => "Se importaron {$correlative} registros correctamente.",
                'total_records' => $correlative,
            ];
        });

        // Liberar memoria
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $result;
    }

    /**
     * Valida que las columnas del Excel coincidan con las esperadas.
     */
    private function validateColumns($sheet, int $headerRow, $expectedColumns): array
    {
        $columnMap = [];
        $errors = [];

        foreach ($expectedColumns as $col) {
            $cellCoordinate = Coordinate::stringFromColumnIndex($col->position) . $headerRow;
            $cellValue = trim((string) $sheet->getCell($cellCoordinate)->getValue());
            $cellValue = preg_replace('/\s+/', ' ', $cellValue);
            $expectedName = preg_replace('/\s+/', ' ', trim($col->name));

            if (mb_strtolower($cellValue) !== mb_strtolower($expectedName)) {
                $errors[] = "Columna {$col->position}: se esperaba '{$col->name}', se encontró '{$cellValue}'.";
            } else {
                $columnMap[$col->internal_key] = $col->position;
            }
        }

        if (!empty($errors)) {
            return [
                'success'       => false,
                'message'       => "Error de validación de columnas:\n" . implode("\n", $errors),
                'total_records' => 0,
            ];
        }

        return [
            'success'    => true,
            'column_map' => $columnMap,
        ];
    }

    /**
     * Valida que los registros estén ordenados por N° Rubro de menor a mayor.
     */
    private function validateRubroOrder($sheet, array $columnMap, int $dataStartRow, int $highestRow): array
    {
        $rubroCol = $columnMap['n_rubro'] ?? null;
        if (!$rubroCol) {
            return ['success' => true];
        }

        $prevRubro = 0;

        for ($row = $dataStartRow; $row <= $highestRow; $row++) {
            $cellCoordinate = Coordinate::stringFromColumnIndex($rubroCol) . $row;
            $cellValue = trim((string) $sheet->getCell($cellCoordinate)->getValue());
            $rubroValue = (int) $cellValue;

            if ($rubroValue === 0) {
                continue;
            }

            if ($rubroValue < $prevRubro) {
                return [
                    'success'       => false,
                    'message'       => "Error: la columna 'N° Rubro' no está ordenada de menor a mayor. "
                                     . "En la fila {$row} el rubro es {$rubroValue} pero el anterior era {$prevRubro}.",
                    'total_records' => 0,
                ];
            }

            $prevRubro = $rubroValue;
        }

        return ['success' => true];
    }
}

/**
 * Filtro para leer solo las columnas necesarias del Excel.
 * Esto evita cargar los desgloses por rubro (columna P en adelante).
 */
class ColumnReadFilter implements IReadFilter
{
    private int $maxColumn;

    public function __construct(int $maxColumn)
    {
        $this->maxColumn = $maxColumn;
    }

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        // Convertir letra de columna a número (A=1, B=2, ..., O=15)
        $colNumber = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($columnAddress);

        return $colNumber <= $this->maxColumn;
    }
}