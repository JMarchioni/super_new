<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ExpectedColumnResource\Pages;
use App\Models\ExpectedColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables;
use Filament\Tables\Table;
use BackedEnum;
use UnitEnum;

class ExpectedColumnResource extends Resource
{
    protected static ?string $model = ExpectedColumn::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-table-cells';
    protected static UnitEnum|string|null $navigationGroup = 'Configuración';
    protected static ?string $modelLabel = 'Columna Esperada';
    protected static ?string $pluralModelLabel = 'Columnas Esperadas';
    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('position')
                ->label('Posición')
                ->required()
                ->numeric()
                ->minValue(1)
                ->unique(ignoreRecord: true)
                ->helperText('Orden de la columna en el Excel (1, 2, 3...)'),

            TextInput::make('name')
                ->label('Nombre en Excel')
                ->required()
                ->maxLength(255)
                ->helperText('Nombre exacto que debe tener el encabezado en el Excel'),

            TextInput::make('internal_key')
                ->label('Clave interna')
                ->required()
                ->maxLength(100)
                ->unique(ignoreRecord: true)
                ->regex('/^[a-z_]+$/')
                ->helperText('Identificador interno en snake_case (ej: c_costo, monto)'),

            Toggle::make('is_required')
                ->label('Obligatoria')
                ->default(true),

            Toggle::make('is_active')
                ->label('Activa')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('position')
                    ->label('Pos.')
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre en Excel')
                    ->searchable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('internal_key')
                    ->label('Clave interna')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\IconColumn::make('is_required')
                    ->label('Obligatoria')
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean(),
            ])
            ->defaultSort('position')
            ->reorderable('position')
            ->recordActions([
                EditAction::make(),
            ]);
        }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListExpectedColumns::route('/'),
            'create' => Pages\CreateExpectedColumn::route('/create'),
            'edit'   => Pages\EditExpectedColumn::route('/{record}/edit'),
        ];
    }
}
