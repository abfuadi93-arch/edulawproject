<?php

namespace App\Filament\Resources\SiteMetrics;

use App\Filament\Resources\SiteMetrics\Pages\EditSiteMetric;
use App\Filament\Resources\SiteMetrics\Pages\ListSiteMetrics;
use App\Models\SiteMetric;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SiteMetricResource extends Resource
{
    protected static ?string $model = SiteMetric::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan Situs';

    protected static ?string $navigationLabel = 'Statistik Situs';

    protected static ?string $modelLabel = 'Statistik';

    protected static ?string $pluralModelLabel = 'Statistik Situs';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    // Gate::before meloloskan super admin dari policy, jadi larangan ditegaskan di sini.
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Angka Publik')
                ->description('Angka tampil di beranda dan halaman Tentang hanya jika diaktifkan.')
                ->schema([
                    TextInput::make('value')
                        ->label('Angka')
                        ->helperText('Contoh penulisan: 3.800+')
                        ->regex('/^\d{1,3}(\.\d{3})*\+?$/')
                        ->validationMessages(['regex' => 'Tulis angka dengan titik pemisah ribuan, boleh diakhiri tanda +.'])
                        ->requiredIfAccepted('is_active')
                        ->maxLength(20),
                    Textarea::make('evidence_note')
                        ->label('Dasar Angka')
                        ->helperText('Catat sumbernya, misalnya rekap daftar hadir. Catatan ini hanya terlihat di admin.')
                        ->requiredIfAccepted('is_active')
                        ->rows(4)
                        ->maxLength(2000),
                    Toggle::make('is_active')
                        ->label('Tampilkan di situs'),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->label('Statistik'),
                TextColumn::make('value')->label('Angka')->placeholder('Belum diisi'),
                IconColumn::make('is_active')->label('Tampil di situs')->boolean(),
                TextColumn::make('updated_at')->label('Diperbarui')->dateTime('d M Y, H:i'),
            ])
            ->paginated(false)
            ->recordActions([EditAction::make()->label('Sunting')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSiteMetrics::route('/'),
            'edit' => EditSiteMetric::route('/{record}/edit'),
        ];
    }
}
