<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AspirationResource\Pages;
use App\Models\Aspiration;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AspirationResource extends Resource
{
    protected static ?string $model = Aspiration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $navigationLabel = 'Kotak Masuk Aspirasi';

    protected static ?string $modelLabel = 'Aspirasi';

    protected static ?string $pluralModelLabel = 'Kotak Masuk Aspirasi';

    protected static string|UnitEnum|null $navigationGroup = 'Interaksi Publik';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = Aspiration::query()
            ->where('status', Aspiration::STATUS_NEW)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Aspirasi Warga')
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('sender_name')
                            ->label('Nama Pengirim')
                            ->disabled(),
                        TextInput::make('contact')
                            ->label('Kontak')
                            ->disabled(),
                        TextInput::make('category')
                            ->label('Kategori')
                            ->disabled(),
                    ]),
                    TextInput::make('subject')
                        ->label('Subjek')
                        ->disabled()
                        ->columnSpanFull(),
                    Textarea::make('message')
                        ->label('Isi Pesan')
                        ->rows(5)
                        ->disabled()
                        ->columnSpanFull(),
                    FileUpload::make('attachment_path')
                        ->label('Lampiran')
                        ->disk('public')
                        ->disabled()
                        ->downloadable()
                        ->openable()
                        ->columnSpanFull(),
                ]),

            Section::make('Tindak Lanjut Admin')
                ->schema([
                    Select::make('status')
                        ->label('Status Penanganan')
                        ->options([
                            Aspiration::STATUS_NEW => 'Baru',
                            Aspiration::STATUS_IN_PROGRESS => 'Diproses',
                            Aspiration::STATUS_RESOLVED => 'Selesai',
                        ])
                        ->required(),
                    Textarea::make('admin_notes')
                        ->label('Tanggapan / Catatan Admin')
                        ->helperText('Jika status diatur ke "Selesai" dan kolom ini diisi, aspirasi beserta tanggapannya akan tampil otomatis di Beranda dan bawah form Aspirasi (kontak pengirim tetap dirahasiakan).')
                        ->rows(4)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sender_name')
                    ->label('Pengirim')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('contact')
                    ->label('Kontak')
                    ->searchable(),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('subject')
                    ->label('Subjek')
                    ->searchable()
                    ->limit(45),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Aspiration::STATUS_NEW => 'warning',
                        Aspiration::STATUS_IN_PROGRESS => 'info',
                        Aspiration::STATUS_RESOLVED => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Aspiration::STATUS_NEW => 'Baru',
                        Aspiration::STATUS_IN_PROGRESS => 'Diproses',
                        Aspiration::STATUS_RESOLVED => 'Selesai',
                        default => $state,
                    }),
                TextColumn::make('created_at')
                    ->label('Masuk Pada')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        Aspiration::STATUS_NEW => 'Baru',
                        Aspiration::STATUS_IN_PROGRESS => 'Diproses',
                        Aspiration::STATUS_RESOLVED => 'Selesai',
                    ]),
            ])
            ->recordActions([
                EditAction::make()->label('Tindak Lanjut'),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAspirations::route('/'),
            'edit' => Pages\EditAspiration::route('/{record}/edit'),
        ];
    }
}
