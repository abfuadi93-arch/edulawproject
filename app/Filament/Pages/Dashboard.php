<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\LatestInsightsWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Ruang Kerja Edulaw';

    protected static ?string $navigationLabel = 'Dasbor';

    protected static ?int $navigationSort = -10;

    /** Artikel yang baru diperbarui sudah tercakup di Aktivitas Terbaru. */
    public function getWidgets(): array
    {
        return array_values(array_diff(parent::getWidgets(), [LatestInsightsWidget::class]));
    }

    public function getHeading(): null
    {
        return null;
    }

    public function getSubheading(): ?string
    {
        return null;
    }

    public function getColumns(): int|array
    {
        return [
            'md' => 6,
            'xl' => 12,
        ];
    }
}
