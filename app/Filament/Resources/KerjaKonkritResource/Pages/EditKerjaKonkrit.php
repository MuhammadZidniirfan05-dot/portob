<?php

namespace App\Filament\Resources\KerjaKonkritResource\Pages;

use App\Filament\Resources\KerjaKonkritResource;
use App\Services\SocialMedia\PublishingMediaService;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditKerjaKonkrit extends EditRecord
{
    protected static string $resource = KerjaKonkritResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $posts = app(PublishingMediaService::class)->dispatchForKerjaKonkrit($this->record);

        if (count($posts) > 0) {
            Notification::make()
                ->title('Auto-post media sosial dijadwalkan ke antrean.')
                ->info()
                ->send();
        }
    }
}
