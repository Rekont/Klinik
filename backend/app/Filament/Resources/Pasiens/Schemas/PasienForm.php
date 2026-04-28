<?php

namespace App\Filament\Resources\Pasiens\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class PasienForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                ->label('User')
                ->searchable()
                ->required(),
                TextInput::make('nama')
                    ->label('Nama')
                    ->required(),
                Textarea::make('alamat')
                    ->label('Alamat')
                    ->columnSpanFull(),
                TextInput::make('no_hp')
                    ->label('No HP')
                    ->required(),
            ]);
    }
}
