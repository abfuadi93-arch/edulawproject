<?php

namespace App\Filament\Resources\LegalFields\Pages;

use App\Filament\Resources\Concerns\HasEdulawResourceList;
use App\Filament\Resources\LegalFields\LegalFieldResource;
use Filament\Resources\Pages\ListRecords;

class ListLegalFields extends ListRecords
{
    use HasEdulawResourceList;

    protected static string $resource = LegalFieldResource::class;

    protected function getListDescription(): string
    {
        return 'Kelola bidang hukum untuk penjelajahan tulisan menurut tema.';
    }

    protected function getCreateButtonLabel(): string
    {
        return 'Tambah Bidang';
    }
}
