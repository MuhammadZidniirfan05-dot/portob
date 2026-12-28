<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GagasanResource\Pages;
use App\Models\Gagasan;
use App\Services\WebpImageService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

class GagasanResource extends Resource
{
    protected static ?string $model = Gagasan::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static ?string $navigationLabel = 'Gagasan';

    protected static ?string $modelLabel = 'Gagasan';

    protected static ?string $pluralModelLabel = 'Gagasan';

    protected static string | UnitEnum | null $navigationGroup = 'Konten Website';

    protected static ?int $navigationSort = 3;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Tulisan & Gagasan')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('title')
                            ->label('Judul Gagasan')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set): void {
                                if ($operation === 'create' && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Slug URL')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                    ]),
                    Grid::make(3)->schema([
                        TextInput::make('topic')
                            ->label('Topik')
                            ->placeholder('Contoh: Ekonomi Daerah, Pendidikan, Tata Kelola')
                            ->maxLength(100),
                        TextInput::make('reading_time_minutes')
                            ->label('Estimasi Baca (Menit)')
                            ->numeric()
                            ->default(3)
                            ->minValue(1)
                            ->maxValue(60),
                        DateTimePicker::make('published_at')
                            ->label('Tanggal Publikasi')
                            ->default(now()),
                    ]),
                    Textarea::make('excerpt')
                        ->label('Ringkasan / Kutipan Pembuka')
                        ->rows(3)
                        ->columnSpanFull(),
                    RichEditor::make('content')
                        ->label('Isi Gagasan Lengkap')
                        ->required()
                        ->columnSpanFull(),
                    FileUpload::make('cover_image_path')
                        ->label('Gambar Sampul (Opsional · Otomatis WebP)')
                        ->disk('public')
                        ->directory('gagasan')
                        ->image()
                        ->imageEditor()
                        ->maxSize(5120)
                        ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => app(WebpImageService::class)->storeAsWebp($file, 'gagasan', 82, 1600))
                        ->columnSpanFull(),
                    Toggle::make('is_published')
                        ->label('Publikasikan ke Website')
                        ->default(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_image_path')
                    ->label('Sampul')
                    ->disk('public')
                    ->square(),
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable()
                    ->limit(50),
                TextColumn::make('topic')
                    ->label('Topik')
                    ->badge()
                    ->searchable(),
                TextColumn::make('reading_time_minutes')
                    ->label('Baca')
                    ->suffix(' mnt'),
                IconColumn::make('is_published')
                    ->label('Publik')
                    ->boolean(),
                TextColumn::make('published_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('published_at', 'desc')
            ->filters([
                TernaryFilter::make('is_published')
                    ->label('Status Publikasi'),
            ])
            ->recordActions([
                EditAction::make(),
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
            'index' => Pages\ListGagasans::route('/'),
            'create' => Pages\CreateGagasan::route('/create'),
            'edit' => Pages\EditGagasan::route('/{record}/edit'),
        ];
    }
}
