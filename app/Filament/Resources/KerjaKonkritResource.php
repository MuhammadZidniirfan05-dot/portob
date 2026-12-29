<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KerjaKonkritResource\Pages;
use App\Filament\Resources\KerjaKonkritResource\RelationManagers\SocialMediaPostsRelationManager;
use App\Models\KerjaKonkrit;
use App\Services\CaptionGeneratorService;
use App\Services\WebpImageService;
use BackedEnum;
use Filament\Actions\Action;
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
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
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

class KerjaKonkritResource extends Resource
{
    protected static ?string $model = KerjaKonkrit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?string $navigationLabel = 'Kerja Konkrit';

    protected static ?string $modelLabel = 'Kerja Konkrit';

    protected static ?string $pluralModelLabel = 'Kerja Konkrit';

    protected static string|UnitEnum|null $navigationGroup = 'Konten Website';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Konten Program Kerja')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('title')
                            ->label('Judul Program')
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
                    Grid::make(2)->schema([
                        TextInput::make('category')
                            ->label('Kategori')
                            ->placeholder('Contoh: Infrastruktur, Pendidikan, Ekonomi & UMKM')
                            ->maxLength(100),
                        DateTimePicker::make('published_at')
                            ->label('Tanggal Publikasi')
                            ->default(now()),
                    ]),
                    Textarea::make('summary')
                        ->label('Ringkasan Singkat')
                        ->rows(3)
                        ->columnSpanFull(),
                    RichEditor::make('content')
                        ->label('Isi Artikel Lengkap')
                        ->required()
                        ->columnSpanFull(),
                    FileUpload::make('image_path')
                        ->label('Gambar Utama (Otomatis WebP)')
                        ->disk('public')
                        ->directory('kerja-konkrit')
                        ->image()
                        ->imageEditor()
                        ->maxSize(5120)
                        ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => app(WebpImageService::class)->storeAsWebp($file, 'kerja-konkrit', 82, 1600))
                        ->columnSpanFull(),
                    Toggle::make('is_published')
                        ->label('Publikasikan ke Website')
                        ->default(false),
                ]),

            Section::make('Auto-Post Media Sosial (Meta)')
                ->description('Atur caption dan target distribusi otomatis ke Facebook Page & Instagram Business.')
                ->schema([
                    Textarea::make('social_caption')
                        ->label('Caption Media Sosial')
                        ->rows(5)
                        ->placeholder('Tulis caption untuk Facebook & Instagram, atau klik tombol Generate Caption AI.')
                        ->hintAction(
                            Action::make('generateCaptionAi')
                                ->label('Generate Caption AI')
                                ->icon(Heroicon::OutlinedSparkles)
                                ->color('primary')
                                ->action(function (Get $get, Set $set): void {
                                    $title = trim((string) $get('title'));

                                    if ($title === '') {
                                        Notification::make()
                                            ->title('Judul program harus diisi terlebih dahulu.')
                                            ->warning()
                                            ->send();

                                        return;
                                    }

                                    $slug = trim((string) $get('slug')) ?: Str::slug($title);
                                    $articleUrl = $slug !== ''
                                        ? route('kerja-konkrit.show', ['slug' => $slug])
                                        : null;

                                    $result = app(CaptionGeneratorService::class)->generate(
                                        $title,
                                        $get('category'),
                                        $get('summary'),
                                        $get('content'),
                                        $articleUrl,
                                    );

                                    $set('social_caption', $result['caption']);

                                    Notification::make()
                                        ->title($result['source'] === 'gemini'
                                            ? 'Caption berhasil dibuat dengan Gemini AI.'
                                            : 'Caption berhasil dibuat dengan generator fallback internal.')
                                        ->success()
                                        ->send();
                                }),
                        )
                        ->columnSpanFull(),
                    Grid::make(2)->schema([
                        Toggle::make('auto_post_fb')
                            ->label('Auto-Post ke Facebook Page')
                            ->default(false),
                        Toggle::make('auto_post_ig')
                            ->label('Auto-Post ke Instagram Business')
                            ->default(false),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Gambar')
                    ->disk('public')
                    ->square(),
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable()
                    ->limit(45),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->searchable(),
                IconColumn::make('auto_post_fb')
                    ->label('FB')
                    ->boolean(),
                IconColumn::make('auto_post_ig')
                    ->label('IG')
                    ->boolean(),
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

    public static function getRelations(): array
    {
        return [
            SocialMediaPostsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKerjaKonkrits::route('/'),
            'create' => Pages\CreateKerjaKonkrit::route('/create'),
            'edit' => Pages\EditKerjaKonkrit::route('/{record}/edit'),
        ];
    }
}
