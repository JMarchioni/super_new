<?php

namespace Database\Seeders;

use App\Models\Rubro;
use Illuminate\Database\Seeder;

class RubroSeeder extends Seeder
{
    public function run(): void
    {
        $rubros = [
            ['number' => 1,  'name' => 'Personal'],
            ['number' => 2,  'name' => 'Alimentación'],
            ['number' => 3,  'name' => 'Material Educativo'],
            ['number' => 4,  'name' => 'Gastos de Oper. y Adm.'],
            ['number' => 5,  'name' => 'Equipamiento'],
            ['number' => 6,  'name' => 'Mant. y Reparaciones'],
            ['number' => 7,  'name' => 'Capacit. y Seminario'],
            ['number' => 8,  'name' => 'Convenio'],
            ['number' => 9,  'name' => 'Informática'],
            ['number' => 10, 'name' => 'Vehículos'],
            ['number' => 11, 'name' => 'Inmuebles'],
        ];

        foreach ($rubros as $rubro) {
            Rubro::updateOrCreate(
                ['number' => $rubro['number']],
                $rubro
            );
        }
    }
}
