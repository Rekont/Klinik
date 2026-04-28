<?php

namespace App\Filament\Resources\Antrians\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Carbon\Carbon;
use Filament\Tables\Table;

class AntriansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('pasien_id')
                    ->label('Nama Pasien')
                    ->getStateUsing(fn ($record) => $record->pasien ? $record->pasien->nama : '-')
                    ->searchable(),
                TextColumn::make('dokter_id')
                    ->label('Nama Dokter')
                    ->getStateUsing(fn ($record) => $record->dokter ? $record->dokter->nama : '-'),
                TextColumn::make('jadwal_id')
                    ->label('Jadwal')
                    ->getStateUsing(fn ($record) => $record->jadwal 
                        ? $record->jadwal->hari . ' ' . 
                          Carbon::parse($record->jadwal->jam_mulai)->format('H:i') . '-' . 
                          Carbon::parse($record->jadwal->jam_selesai)->format('H:i') 
                        : '-'),
                TextColumn::make('nomor_antrian')
                    ->label('Nomor Antrian')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
