<?php

namespace Database\Seeders;

use App\Models\ExpectedColumn;
use Illuminate\Database\Seeder;

class ExpectedColumnSeeder extends Seeder
{
    public function run(): void
    {
        // Columnas extraídas del Excel "Gto Efectivo SEPTIEMBRE-2025"
        // Fila 11 tiene los headers reales de datos (fila 1 es de verificación)
        $columns = [
            ['position' => 1,  'name' => 'C.COSTO',                                               'internal_key' => 'c_costo'],
            ['position' => 2,  'name' => 'EGRESO / INGRESO',                                      'internal_key' => 'egreso_ingreso'],
            ['position' => 3,  'name' => 'FECHA COMP.',                                            'internal_key' => 'fecha_comp'],
            ['position' => 4,  'name' => 'TRASPASO DE RENDICIÓN',                                  'internal_key' => 'traspaso_rendicion'],
            ['position' => 5,  'name' => 'DETALLE',                                                'internal_key' => 'detalle'],
            ['position' => 6,  'name' => 'POSICIÓN PRESUPUESTARIA',                                'internal_key' => 'posicion_presupuestaria'],
            ['position' => 7,  'name' => 'MONTO',                                                  'internal_key' => 'monto'],
            ['position' => 8,  'name' => 'FORMA DE PAGO EFECTIVO/ TRANSFERENCIA/  CHEQUE',         'internal_key' => 'forma_pago'],
            ['position' => 9,  'name' => 'N° Factura/BH/boleta',                                   'internal_key' => 'n_factura'],
            ['position' => 10, 'name' => 'Fecha Factura/BH/boleta',                                'internal_key' => 'fecha_factura'],
            ['position' => 11, 'name' => 'NOMBRE PROVEEDOR',                                       'internal_key' => 'nombre_proveedor'],
            ['position' => 12, 'name' => 'Fondo',                                                  'internal_key' => 'fondo'],
            ['position' => 13, 'name' => 'Clasificación Corriente/ Capital',                       'internal_key' => 'clasificacion'],
            ['position' => 14, 'name' => 'Tipo de Gasto (Res. 30 de 20215 CGR)',                   'internal_key' => 'tipo_gasto'],
            ['position' => 15, 'name' => 'N° Rubro',                                               'internal_key' => 'n_rubro'],
        ];

        foreach ($columns as $col) {
            ExpectedColumn::updateOrCreate(
                ['position' => $col['position']],
                array_merge($col, ['is_required' => true, 'is_active' => true])
            );
        }
    }
}
