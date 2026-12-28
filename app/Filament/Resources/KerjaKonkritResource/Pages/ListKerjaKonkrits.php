<?php

namespace App\Filament\Resources\KerjaKonkritResource\Pages;

use App\Filament\Resources\KerjaKonkritResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKerjaKonkrits extends ListRecords
{
    protected static string $resource = KerjaKonkritResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
