<?php

namespace App\Filament\Pages;

use App\Models\Profile;
use App\Services\WebpImageService;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

class ManageProfile extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?string $navigationLabel = 'Profil & Beranda';

    protected static ?string $title = 'Pengaturan Profil & Beranda';

    protected static string | UnitEnum | null $navigationGroup = 'Konten Website';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.manage-profile';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $profile = Profile::query()->firstOrCreate(
            ['id' => 1],
            ['full_name' => 'Bambang Supradono'],
        );

        $this->form->fill($profile->only([
            'full_name',
            'tagline',
            'hero_summary',
            'hero_image_path',
            'profile_photo_path',
            'biography',
            'vision',
            'missions',
            'track_records',
            'youtube_embed_url',
            'maps_embed_url',
            'contact_email',
            'contact_phone',
        ]));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Identitas & Hero Beranda')
                    ->description('Informasi utama yang ditampilkan pada bagian atas halaman Beranda.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('full_name')
                                ->label('Nama Lengkap')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('tagline')
                                ->label('Tagline / Slogan')
                                ->maxLength(255),
                        ]),
                        Textarea::make('hero_summary')
                            ->label('Ringkasan Hero')
                            ->rows(3)
                            ->columnSpanFull(),
                        Grid::make(2)->schema([
                            FileUpload::make('hero_image_path')
                                ->label('Gambar Hero (Otomatis WebP)')
                                ->disk('public')
                                ->directory('profiles')
                                ->image()
                                ->imageEditor()
                                ->maxSize(5120)
                                ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => app(WebpImageService::class)->storeAsWebp($file, 'profiles', 82, 1600)),
                            FileUpload::make('profile_photo_path')
                                ->label('Foto Profil (Otomatis WebP)')
                                ->disk('public')
                                ->directory('profiles')
                                ->image()
                                ->imageEditor()
                                ->maxSize(5120)
                                ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => app(WebpImageService::class)->storeAsWebp($file, 'profiles', 82, 1200)),
                        ]),
                    ]),

                Section::make('Tentang Saya: Biografi, Visi & Misi')
                    ->schema([
                        RichEditor::make('biography')
                            ->label('Biografi')
                            ->columnSpanFull(),
                        Textarea::make('vision')
                            ->label('Visi')
                            ->rows(3)
                            ->columnSpanFull(),
                        Repeater::make('missions')
                            ->label('Daftar Misi')
                            ->schema([
                                TextInput::make('item')
                                    ->label('Poin Misi')
                                    ->required()
                                    ->maxLength(500),
                            ])
                            ->addActionLabel('Tambah Misi')
                            ->reorderable()
                            ->collapsible()
                            ->columnSpanFull(),
                    ]),

                Section::make('Rekam Jejak & Pengalaman')
                    ->schema([
                        Repeater::make('track_records')
                            ->label('Rekam Jejak')
                            ->schema([
                                Grid::make(2)->schema([
                                    TextInput::make('period')
                                        ->label('Periode')
                                        ->placeholder('Contoh: 2020 - 2024')
                                        ->required()
                                        ->maxLength(100),
                                    TextInput::make('title')
                                        ->label('Jabatan / Peran')
                                        ->required()
                                        ->maxLength(255),
                                ]),
                                Textarea::make('description')
                                    ->label('Deskripsi Singkat')
                                    ->rows(2),
                            ])
                            ->addActionLabel('Tambah Rekam Jejak')
                            ->reorderable()
                            ->collapsible()
                            ->columnSpanFull(),
                    ]),

                Section::make('Embed Media & Kontak')
                    ->schema([
                        TextInput::make('youtube_embed_url')
                            ->label('URL Embed YouTube (Opsional)')
                            ->placeholder('https://www.youtube.com/embed/...')
                            ->url()
                            ->maxLength(255),
                        Textarea::make('maps_embed_url')
                            ->label('URL Embed Google Maps (Opsional)')
                            ->placeholder('https://www.google.com/maps/embed?pb=...')
                            ->rows(2),
                        Grid::make(2)->schema([
                            TextInput::make('contact_email')
                                ->label('Email Kontak')
                                ->email()
                                ->maxLength(255),
                            TextInput::make('contact_phone')
                                ->label('Nomor Telepon / WhatsApp')
                                ->tel()
                                ->maxLength(50),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $profile = Profile::query()->firstOrCreate(
            ['id' => 1],
            ['full_name' => $state['full_name'] ?? 'Bambang Supradono'],
        );

        $profile->update($state);

        Notification::make()
            ->title('Pengaturan profil berhasil disimpan.')
            ->success()
            ->send();
    }
}
