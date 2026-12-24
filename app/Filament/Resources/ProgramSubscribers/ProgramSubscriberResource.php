<?php

namespace App\Filament\Resources\ProgramSubscribers;

use App\Filament\Resources\ProgramSubscribers\Pages\ListProgramSubscribers;
use App\Models\ProgramSubscriber;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProgramSubscriberResource extends Resource
{
    protected static ?string $model = ProgramSubscriber::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Interaksi';

    protected static ?string $navigationLabel = 'Peminat Program';

    protected static ?string $modelLabel = 'Peminat Program';

    protected static ?string $pluralModelLabel = 'Peminat Program';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bell';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')->label('Email')->searchable()->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->state(fn (ProgramSubscriber $record): string => $record->unsubscribed_at ? 'Berhenti' : 'Aktif')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Aktif' ? 'success' : 'gray'),
                TextColumn::make('consented_at')->label('Persetujuan')->dateTime('d M Y, H:i')->sortable(),
                TextColumn::make('confirmation_sent_at')->label('Email konfirmasi')->dateTime('d M Y, H:i')->placeholder('Belum terkirim'),
            ])
            ->defaultSort('consented_at', 'desc')
            ->searchPlaceholder('Cari email...')
            ->emptyStateHeading('Belum ada peminat')
            ->emptyStateDescription('Pendaftar dari formulir "Beri tahu saya" akan tampil di sini.')
            ->filters([
                TernaryFilter::make('active')
                    ->label('Status')
                    ->placeholder('Semua')
                    ->trueLabel('Aktif')
                    ->falseLabel('Berhenti')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNull('unsubscribed_at'),
                        false: fn (Builder $query): Builder => $query->whereNotNull('unsubscribed_at'),
                    ),
            ])
            ->recordActions([DeleteAction::make()->label('Hapus')->requiresConfirmation()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListProgramSubscribers::route('/')];
    }
}
