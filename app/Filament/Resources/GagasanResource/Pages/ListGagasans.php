<?php

namespace App\Filament\Resources\GagasanResource\Pages;

use App\Filament\Resources\GagasanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGagasans extends ListRecords
{
    protected static string $resource = GagasanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
