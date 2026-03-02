<?php

namespace Database\Seeders;

use App\Models\Formula;
use App\Models\FormulaVariable;
use Illuminate\Database\Seeder;

class FormulaSeeder extends Seeder
{
    public function run(): void
    {
        // Fórmula de distribución Normal según Guía Práctica CGR
        // n = floor((N * Z² * p * q) / (e² * (N - 1) + Z² * p * q))
        $formula = Formula::updateOrCreate(
            ['name' => 'Distribución Normal CGR'],
            [
                'expression'  => 'floor((N * Z**2 * p * q) / (e**2 * (N - 1) + Z**2 * p * q))',
                'description' => 'Tamaño de muestra con distribución Normal. Guía Práctica para la construcción de muestras - CGR. Se usa cuando la población es menor a 60.000 registros.',
                'is_active'   => true,
            ]
        );

        $variables = [
            [
                'symbol'             => 'N',
                'name'               => 'Tamaño de la Población',
                'description'        => 'Cantidad total de registros del rubro. Se calcula automáticamente.',
                'default_value'      => null,
                'is_population_size' => true,
            ],
            [
                'symbol'             => 'Z',
                'name'               => 'Nivel de Confianza (Z)',
                'description'        => 'Parámetro estadístico del nivel de confianza. Ej: 1.96 para 95%, 2.576 para 99%, 1.282 para 80%.',
                'default_value'      => 1.96,
                'is_population_size' => false,
            ],
            [
                'symbol'             => 'p',
                'name'               => 'Probabilidad de éxito',
                'description'        => 'Proporción esperada. Por defecto 0.5 (máxima varianza).',
                'default_value'      => 0.5,
                'is_population_size' => false,
            ],
            [
                'symbol'             => 'q',
                'name'               => 'Probabilidad de fracaso',
                'description'        => 'Complemento de p. q = 1 - p.',
                'default_value'      => 0.5,
                'is_population_size' => false,
            ],
            [
                'symbol'             => 'e',
                'name'               => 'Margen de error',
                'description'        => 'Error muestral de estimación. Ej: 0.10 para 10%.',
                'default_value'      => 0.10,
                'is_population_size' => false,
            ],
        ];

        foreach ($variables as $var) {
            FormulaVariable::updateOrCreate(
                ['formula_id' => $formula->id, 'symbol' => $var['symbol']],
                $var
            );
        }
    }
}
