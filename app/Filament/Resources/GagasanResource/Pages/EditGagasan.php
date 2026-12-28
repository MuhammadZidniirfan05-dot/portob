<?php

namespace App\Filament\Resources\GagasanResource\Pages;

use App\Filament\Resources\GagasanResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGagasan extends EditRecord
{
    protected static string $resource = GagasanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
