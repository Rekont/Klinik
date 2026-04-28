<?php

namespace App\Filament\Resources\Antrians;

use App\Filament\Resources\Antrians\Pages\CreateAntrian;
use App\Filament\Resources\Antrians\Pages\EditAntrian;
use App\Filament\Resources\Antrians\Pages\ListAntrians;
use App\Filament\Resources\Antrians\Schemas\AntrianForm;
use App\Filament\Resources\Antrians\Tables\AntriansTable;
use App\Models\Antrian;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AntrianResource extends Resource
{
    protected static ?string $model = Antrian::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?string $recordTitleAttribute = 'Antrian';

    public static function form(Schema $schema): Schema
    {
        return AntrianForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AntriansTable::configure($table);
    }

    protected static function mutateFormDataBeforeCreate(array $data): array
    {
        $data['nomor_antrian'] = Antrian::generateNomor(
            $data['dokter_id'],
            now()
        );
    
        $data['tanggal'] = now();
    
        return $data;
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAntrians::route('/'),
            'create' => CreateAntrian::route('/create'),
            'edit' => EditAntrian::route('/{record}/edit'),
        ];
    }
}
