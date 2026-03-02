# Sistema de Muestreo CGR

## Estructura de archivos

Cada archivo debe colocarse en la ruta indicada dentro de tu proyecto Laravel.

```
tu-proyecto-laravel/
│
├── database/
│   ├── migrations/
│   │   ├── 2025_01_01_000001_create_rubros_table.php
│   │   ├── 2025_01_01_000002_create_expected_columns_table.php
│   │   ├── 2025_01_01_000003_create_formulas_table.php
│   │   ├── 2025_01_01_000004_create_formula_variables_table.php
│   │   ├── 2025_01_01_000005_create_sampling_processes_table.php
│   │   ├── 2025_01_01_000006_create_expense_records_table.php
│   │   ├── 2025_01_01_000007_create_sample_executions_table.php
│   │   ├── 2025_01_01_000008_create_sample_execution_variables_table.php
│   │   ├── 2025_01_01_000009_create_sample_execution_rubros_table.php
│   │   └── 2025_01_01_000010_create_sample_execution_records_table.php
│   │
│   └── seeders/
│       ├── RubroSeeder.php
│       ├── ExpectedColumnSeeder.php
│       └── FormulaSeeder.php
│
├── app/
│   ├── Models/
│   │   ├── Rubro.php
│   │   ├── ExpectedColumn.php
│   │   ├── Formula.php
│   │   ├── FormulaVariable.php
│   │   ├── SamplingProcess.php
│   │   ├── ExpenseRecord.php
│   │   ├── SampleExecution.php
│   │   ├── SampleExecutionVariable.php
│   │   ├── SampleExecutionRubro.php
│   │   └── SampleExecutionRecord.php
│   │
│   ├── Services/
│   │   ├── FormulaEvaluator.php
│   │   ├── SamplingService.php
│   │   └── ExcelImportService.php
│   │
│   └── Filament/
│       └── Resources/
│           ├── RubroResource.php
│           ├── RubroResource/Pages/
│           │   ├── ListRubros.php
│           │   ├── CreateRubro.php
│           │   └── EditRubro.php
│           │
│           ├── ExpectedColumnResource.php
│           ├── ExpectedColumnResource/Pages/
│           │   ├── ListExpectedColumns.php
│           │   ├── CreateExpectedColumn.php
│           │   └── EditExpectedColumn.php
│           │
│           ├── FormulaResource.php
│           ├── FormulaResource/Pages/
│           │   ├── ListFormulas.php
│           │   ├── CreateFormula.php
│           │   └── EditFormula.php
│           │
│           ├── SamplingProcessResource.php
│           ├── SamplingProcessResource/Pages/
│           │   ├── ListSamplingProcesses.php
│           │   ├── CreateSamplingProcess.php
│           │   ├── EditSamplingProcess.php
│           │   └── ViewSamplingProcess.php
│           ├── SamplingProcessResource/RelationManagers/
│           │   ├── ExpenseRecordsRelationManager.php
│           │   └── SampleExecutionsRelationManager.php
│           │
│           ├── SampleExecutionResource.php
│           ├── SampleExecutionResource/Pages/
│           │   ├── ListSampleExecutions.php
│           │   └── ViewSampleExecution.php
│           └── SampleExecutionResource/RelationManagers/
│               └── SelectedRecordsRelationManager.php
```

---

## Instalación desde cero

### 1. Crear proyecto Laravel 12

```bash
composer create-project laravel/laravel sistema-muestreo
cd sistema-muestreo
```

### 2. Configurar PostgreSQL en .env

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sistema_muestreo
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_password
```

### 3. Instalar dependencias

```bash
# Filament 4
composer require filament/filament:"^4.0"
php artisan filament:install --panels

# Spatie Permission
composer require spatie/laravel-permission
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"

# Maatwebsite Excel (para leer archivos, aunque usamos PhpSpreadsheet directamente)
composer require phpoffice/phpspreadsheet

# Symfony ExpressionLanguage
composer require symfony/expression-language
```

### 4. Copiar archivos

Copia cada archivo del paquete a la ruta correspondiente según la estructura de arriba.

### 5. Registrar seeders en DatabaseSeeder.php

Archivo: `database/seeders/DatabaseSeeder.php`

```php
public function run(): void
{
    $this->call([
        RubroSeeder::class,
        ExpectedColumnSeeder::class,
        FormulaSeeder::class,
    ]);
}
```

### 6. Ejecutar migraciones y seeders

```bash
php artisan migrate
php artisan db:seed
```

### 7. Crear usuario admin de Filament

```bash
php artisan make:filament-user
```

### 8. Generar las páginas de Filament

Filament necesita las clases de páginas. Generarlas manualmente o con:

```bash
# Para cada Resource, crear las páginas estándar.
# Ejemplo para RubroResource:
php artisan make:filament-resource Rubro --generate
# NOTA: Esto sobreescribiría el Resource. Es mejor crear solo las páginas:
```

Las páginas son archivos simples. Aquí van los de cada resource:

**RubroResource/Pages/ListRubros.php:**

```php
<?php
namespace App\Filament\Resources\RubroResource\Pages;
use App\Filament\Resources\RubroResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRubros extends ListRecords
{
    protected static string $resource = RubroResource::class;
    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
```

**Patrón idéntico para todos los List, Create, Edit, View.**
Create → `extends CreateRecord`, Edit → `extends EditRecord`, View → `extends ViewRecord`.

Solo cambia el nombre de la clase y el `$resource`.

---

## Diagrama de flujo del sistema

```
1. CREAR PROCESO
   └─ Seleccionar mes/año

2. CARGAR EXCEL
   ├─ Validar columnas (vs expected_columns)
   ├─ Validar orden por N° Rubro
   ├─ Asignar correlativo 1..N
   ├─ Calcular cod_sdep (correlativo-comprobante-monto)
   └─ Guardar registros en expense_records

3. CALCULAR MUESTRA (repetible)
   ├─ Seleccionar fórmula
   ├─ Ingresar valores de variables (Z, p, q, e)
   ├─ Opcionalmente fijar seed
   ├─ Por cada rubro:
   │   ├─ Contar N (registros del rubro)
   │   ├─ Calcular n = fórmula(N, Z, p, q, e)
   │   ├─ Asignar aleatorio a cada registro (con seed)
   │   ├─ Ordenar por aleatorio desc
   │   └─ Marcar los primeros n como seleccionados
   └─ Guardar TODO (variables, resultados por rubro, aleatorios de cada registro)

4. VER RESULTADOS
   ├─ Resumen por rubro (N, n)
   ├─ Lista de registros seleccionados
   ├─ Historial de todas las ejecuciones
   └─ Seed para reproducibilidad
```

---

## Diagrama Entidad-Relación

```
rubros (1)──────────(N) expense_records (N)──────────(1) sampling_processes
                         │
                         │ (1)
                         │
                         (N)
                    sample_execution_records (N)──(1) sample_executions
                                                       │
                                           ┌───────────┼───────────┐
                                           │           │           │
                                      (N)  │      (N)  │      (1)  │
                              sample_      │  sample_  │   formulas
                              execution_   │  execution│      │
                              variables    │  _rubros  │      (N)
                                           │           │   formula_
                                           │           │   variables
                                           │           │
                                      sampling_processes

expected_columns (independiente, para validación)
```

---

## Notas técnicas

- **Seed reproducible**: Cada rubro usa `mt_srand(seed + rubro_id)` para que los aleatorios
  sean independientes por rubro pero reproducibles con el mismo seed.
- **Auditoría completa**: Cada ejecución guarda un snapshot de las variables usadas,
  el n calculado por rubro, y el valor aleatorio + posición de CADA registro.
- **Sin eliminación**: Las ejecuciones no se eliminan, solo se descartan con motivo.
- **Fórmula dinámica**: Usa Symfony ExpressionLanguage para evaluar. Soporta operadores
  matemáticos, potencias (\*\*), y funciones floor/ceil/round.
