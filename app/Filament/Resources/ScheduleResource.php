<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ScheduleResource\Pages;
use App\Models\Schedule;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ScheduleResource extends Resource
{
    protected static ?string $model = Schedule::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Jadwal Kegiatan';

    protected static ?string $modelLabel = 'Jadwal Kegiatan';

    protected static ?string $pluralModelLabel = 'Jadwal Kegiatan';

    protected static string | UnitEnum | null $navigationGroup = 'Konten Website';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Jadwal Kegiatan')
                ->schema([
                    TextInput::make('title')
                        ->label('Nama Kegiatan')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Textarea::make('description')
                        ->label('Deskripsi')
                        ->rows(3)
                        ->columnSpanFull(),
                    Grid::make(3)->schema([
                        DatePicker::make('event_date')
                            ->label('Tanggal')
                            ->required(),
                        TimePicker::make('start_time')
                            ->label('Waktu Mulai')
                            ->seconds(false),
                        TimePicker::make('end_time')
                            ->label('Waktu Selesai')
                            ->seconds(false),
                    ]),
                    Grid::make(2)->schema([
                        TextInput::make('location')
                            ->label('Lokasi')
                            ->maxLength(255),
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                Schedule::STATUS_UPCOMING => 'Mendatang',
                                Schedule::STATUS_COMPLETED => 'Selesai',
                                Schedule::STATUS_CANCELLED => 'Dibatalkan',
                            ])
                            ->default(Schedule::STATUS_UPCOMING)
                            ->required(),
                    ]),
                    Toggle::make('is_published')
                        ->label('Publikasikan')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Kegiatan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('event_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label('Mulai')
                    ->time('H:i'),
                TextColumn::make('location')
                    ->label('Lokasi')
                    ->searchable()
                    ->limit(35),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Schedule::STATUS_UPCOMING => 'info',
                        Schedule::STATUS_COMPLETED => 'success',
                        Schedule::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Schedule::STATUS_UPCOMING => 'Mendatang',
                        Schedule::STATUS_COMPLETED => 'Selesai',
                        Schedule::STATUS_CANCELLED => 'Dibatalkan',
                        default => $state,
                    }),
                IconColumn::make('is_published')
                    ->label('Publik')
                    ->boolean(),
            ])
            ->defaultSort('event_date', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        Schedule::STATUS_UPCOMING => 'Mendatang',
                        Schedule::STATUS_COMPLETED => 'Selesai',
                        Schedule::STATUS_CANCELLED => 'Dibatalkan',
                    ]),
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
            'index' => Pages\ListSchedules::route('/'),
            'create' => Pages\CreateSchedule::route('/create'),
            'edit' => Pages\EditSchedule::route('/{record}/edit'),
        ];
    }
}
