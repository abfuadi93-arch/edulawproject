<?php

namespace App\Filament\Resources\LegalFields;

use App\Filament\Resources\LegalFields\Pages\CreateLegalField;
use App\Filament\Resources\LegalFields\Pages\EditLegalField;
use App\Filament\Resources\LegalFields\Pages\ListLegalFields;
use App\Models\LegalField;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class LegalFieldResource extends Resource
{
    protected static ?string $model = LegalField::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Referensi';

    protected static ?string $navigationLabel = 'Bidang Hukum';

    protected static ?string $modelLabel = 'Bidang Hukum';

    protected static ?string $pluralModelLabel = 'Bidang Hukum';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-scale';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Bidang')
                ->description('Bidang melengkapi kategori lama. Satu tulisan dapat memiliki lebih dari satu bidang.')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Bidang')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function ($get, $set, ?string $state): void {
                            if (blank($get('slug'))) {
                                $set('slug', Str::slug((string) $state));
                            }
                        }),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->alphaDash()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255),
                    TextInput::make('sort_order')->label('Urutan')->numeric()->minValue(0)->default(0)->required(),
                    Toggle::make('is_active')
                        ->label('Tampilkan di situs')
                        ->helperText('Bidang baru tampil jika sudah memiliki tulisan terbit.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Bidang')->searchable(),
                TextColumn::make('insights_count')->label('Artikel')->badge(),
                IconColumn::make('is_active')->label('Tampil di situs')->boolean(),
                TextColumn::make('sort_order')->label('Urutan')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make()->label('Sunting'),
                DeleteAction::make()
                    ->label('Hapus')
                    ->requiresConfirmation()
                    ->visible(fn (LegalField $record): bool => (int) $record->insights_count === 0),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('insights');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLegalFields::route('/'),
            'create' => CreateLegalField::route('/create'),
            'edit' => EditLegalField::route('/{record}/edit'),
        ];
    }
}
