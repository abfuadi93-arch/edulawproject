<?php

namespace App\Filament\Resources\Insights;

use App\Models\Insight;
use App\Models\InsightContentRevision;
use App\Services\InsightRevisionService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Auth;

final class InsightRevisionAction
{
    public static function make(): Action
    {
        return Action::make('restore_content_revision')
            ->label('Pulihkan Revisi')
            ->visible(fn (Insight $record): bool => Auth::user()?->can('update', $record) && InsightContentRevision::where('insight_id', $record->id)->exists())
            ->schema([
                Select::make('revision_id')->label('Versi sebelumnya')
                    ->options(fn (Insight $record): array => InsightContentRevision::where('insight_id', $record->id)->latest('id')->get()->mapWithKeys(fn ($revision) => [$revision->id => '#'.$revision->id.' · '.$revision->created_at->format('d M Y H:i:s').' · '.($revision->snapshot['article']['title'] ?? '')])->all())
                    ->required()->searchable(),
            ])
            ->requiresConfirmation()
            ->modalDescription('Isi dan catatan kaki diganti dengan versi ini. Versi sekarang tetap disimpan. Slug, status terbit, serta relasi penulis tidak berubah. Perubahan formulir yang belum disimpan akan ditinggalkan.')
            ->action(function (Insight $record, array $data, $livewire): void {
                $revision = InsightContentRevision::where('insight_id', $record->id)->findOrFail($data['revision_id']);
                app(InsightRevisionService::class)->restore($record, $revision, Auth::user());
                $livewire->redirect(InsightResource::getUrl('edit', ['record' => $record]));
            });
    }
}
