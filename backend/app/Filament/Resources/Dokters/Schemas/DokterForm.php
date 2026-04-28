<?php

namespace App\Filament\Resources\Dokters\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DokterForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama')
                    ->required(),
                TextInput::make('spesialis')
                    ->required(),
            ]);
    }
}
