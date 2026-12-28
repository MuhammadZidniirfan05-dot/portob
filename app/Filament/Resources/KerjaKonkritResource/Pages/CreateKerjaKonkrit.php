<?php

namespace App\Filament\Resources\KerjaKonkritResource\Pages;

use App\Filament\Resources\KerjaKonkritResource;
use App\Services\SocialMedia\PublishingMediaService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateKerjaKonkrit extends CreateRecord
{
    protected static string $resource = KerjaKonkritResource::class;

    protected function afterCreate(): void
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
