<?php

namespace App\Filament\Pages;

use App\Models\SocialMediaAccount;
use App\Services\SocialMedia\MetaApiClient;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class SocialMediaSettings extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedShare;

    protected static ?string $navigationLabel = 'Tautkan Medsos';

    protected static ?string $title = 'Tautkan Media Sosial (Meta)';

    protected static string | UnitEnum | null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.social-media-settings';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('connectMeta')
                ->label('Hubungkan Facebook & Instagram')
                ->icon(Heroicon::OutlinedLink)
                ->color('primary')
                ->url(route('meta.oauth.redirect')),
        ];
    }

    public function getIsMetaConfiguredProperty(): bool
    {
        return app(MetaApiClient::class)->isConfigured();
    }

    public function getIsGeminiConfiguredProperty(): bool
    {
        return filled(config('services.gemini.api_key'));
    }

    /**
     * @return Collection<int, SocialMediaAccount>
     */
    public function getAccountsProperty(): Collection
    {
        return SocialMediaAccount::query()
            ->orderBy('platform')
            ->latest()
            ->get();
    }

    public function toggleAccount(int $accountId): void
    {
        $account = SocialMediaAccount::query()->findOrFail($accountId);
        $account->update(['is_active' => ! $account->is_active]);

        Notification::make()
            ->title($account->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.')
            ->success()
            ->send();
    }

    public function disconnectAccount(int $accountId): void
    {
        $account = SocialMediaAccount::query()->findOrFail($accountId);
        $name = $account->account_name;
        $account->delete();

        Notification::make()
            ->title("Akun {$name} berhasil diputuskan.")
            ->success()
            ->send();
    }
}
