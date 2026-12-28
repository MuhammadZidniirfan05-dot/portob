<?php

namespace App\Filament\Resources\KerjaKonkritResource\RelationManagers;

use App\Models\SocialMediaPost;
use App\Services\SocialMedia\PublishingMediaService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SocialMediaPostsRelationManager extends RelationManager
{
    protected static string $relationship = 'socialMediaPosts';

    protected static ?string $title = 'Riwayat Distribusi Media Sosial';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('platform')
                    ->label('Platform')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('socialMediaAccount.account_name')
                    ->label('Akun')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        SocialMediaPost::STATUS_PUBLISHED => 'success',
                        SocialMediaPost::STATUS_PROCESSING => 'info',
                        SocialMediaPost::STATUS_PENDING => 'warning',
                        SocialMediaPost::STATUS_FAILED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('permalink')
                    ->label('Permalink')
                    ->url(fn (?string $state): ?string => $state, shouldOpenInNewTab: true)
                    ->limit(35)
                    ->placeholder('-'),
                TextColumn::make('error_message')
                    ->label('Pesan Error')
                    ->limit(50)
                    ->placeholder('-'),
                TextColumn::make('published_at')
                    ->label('Dipublikasikan')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
            ])
            ->recordActions([
                Action::make('retry')
                    ->label('Retry')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->visible(fn (SocialMediaPost $record): bool => $record->status === SocialMediaPost::STATUS_FAILED)
                    ->requiresConfirmation()
                    ->action(function (SocialMediaPost $record): void {
                        app(PublishingMediaService::class)->retry($record);

                        Notification::make()
                            ->title('Postingan dijadwalkan ulang untuk dikirim.')
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
