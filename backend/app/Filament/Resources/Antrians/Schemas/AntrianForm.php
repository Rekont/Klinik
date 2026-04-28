<?php

namespace App\Filament\Resources\Antrians\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use App\Models\Jadwal;

class AntrianForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Select::make('pasien_id')
                    ->label('Pasien')
                    ->relationship('pasien', 'nama')
                    ->searchable()
                    ->required(),

                Select::make('dokter_id')
                    ->label('Dokter')
                    ->relationship('dokter', 'nama')
                    ->searchable()
                    ->required()
                    ->reactive(),

                Select::make('jadwal_id')
                    ->label('Jadwal')
                    ->options(function (callable $get) {
                        $dokterId = $get('dokter_id');

                        if (!$dokterId) return [];

                        return Jadwal::where('dokter_id', $dokterId)
                            ->get()
                            ->mapWithKeys(function ($item) {
                                return [
                                    $item->id => $item->hari . ' (' . $item->jam_mulai . ' - ' . $item->jam_selesai . ')'
                                ];
                            });
                    })
                    ->searchable()
                    ->required(),

                TextInput::make('nomor_antrian')
                    ->label('Nomor Antrian')
                    ->disabled()
                    ->dehydrated(false),

                Select::make('status')
                    ->label('Status')
                    ->options([
                        'menunggu' => 'Menunggu',
                        'dipanggil' => 'Dipanggil',
                        'selesai' => 'Selesai'
                    ])
                    ->default('menunggu')
                    ->required(),

                DatePicker::make('tanggal')
                    ->label('Tanggal')
                    ->default(now())
                    ->required(),
            ]);
    }
}