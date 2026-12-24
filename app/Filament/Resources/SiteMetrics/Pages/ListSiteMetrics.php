<?php

namespace App\Filament\Resources\SiteMetrics\Pages;

use App\Filament\Resources\Concerns\HasEdulawListPage;
use App\Filament\Resources\SiteMetrics\SiteMetricResource;
use Filament\Resources\Pages\ListRecords;

class ListSiteMetrics extends ListRecords
{
    use HasEdulawListPage;

    protected static string $resource = SiteMetricResource::class;

    protected function getListDescription(): string
    {
        return 'Kelola angka yang diisi manual. Statistik lain dihitung otomatis dari konten yang terbit.';
    }
}
