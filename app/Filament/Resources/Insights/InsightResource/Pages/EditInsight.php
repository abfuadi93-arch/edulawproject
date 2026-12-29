<?php

namespace App\Filament\Resources\Insights\InsightResource\Pages;

use App\Filament\Resources\Insights\InsightResource;
use App\Filament\Resources\Insights\InsightRevisionAction;
use App\Filament\Resources\Pages\EditRecordAndReturn;
use App\Models\Insight;
use App\Services\InsightEditorialWorkflowService;
use App\Services\InsightFootnoteService;
use App\Services\InsightRevisionService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use LogicException;
use Throwable;

class EditInsight extends EditRecordAndReturn
{
    protected ?Insight $footnoteOriginal = null;

    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource = InsightResource::class;

    public function getHeading(): string
    {
        return 'Sunting Artikel';
    }

    public function getSubheading(): ?string
    {
        return 'Lengkapi naskah, atur metadata, lalu kirim untuk ditinjau editor.';
    }

    public function getBreadcrumbs(): array
    {
        return [InsightResource::getUrl('index') => InsightResource::getNavigationLabel(), 'Sunting Artikel'];
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label('Simpan Perubahan');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->label('Batal');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('submit_for_review')
                ->label('Kirim untuk Ditinjau')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Kirim naskah untuk ditinjau?')
                ->modalDescription('Perubahan disimpan dan status berubah dari Draf menjadi Ditinjau. Naskah tidak dapat diedit Penulis sampai Editor meminta perbaikan.')
                ->modalSubmitActionLabel('Simpan & Kirim')
                ->visible(fn (): bool => InsightResource::canSubmitRecord($this->getRecord()))
                ->action(function (): void {
                    try {
                        $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                        app(InsightEditorialWorkflowService::class)->submit($this->getRecord()->refresh(), Auth::user());

                        Notification::make()
                            ->success()
                            ->title('Naskah berhasil dikirim')
                            ->body('Status naskah sekarang Ditinjau.')
                            ->send();

                        $this->redirect(InsightResource::getUrl('index'));
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Naskah belum dapat dikirim')
                            ->body(collect($exception->errors())->flatten()->implode(' '))
                            ->persistent()
                            ->send();
                    } catch (Throwable $exception) {
                        report($exception);

                        $message = $exception instanceof AuthorizationException || $exception instanceof LogicException
                            ? $exception->getMessage()
                            : 'Terjadi kesalahan saat mengirim naskah. Muat ulang halaman lalu coba kembali.';

                        Notification::make()
                            ->danger()
                            ->title('Naskah gagal dikirim')
                            ->body($message)
                            ->persistent()
                            ->send();
                    }
                }),

            InsightRevisionAction::make(),

            Action::make('preview')
                ->label('Pratinjau')
                ->icon('heroicon-o-eye')
                ->url(fn (): ?string => filled($this->record?->slug)
                    ? route('insights.show', $this->record->slug)
                    : null)
                ->openUrlInNewTab()
                ->visible(fn (): bool => filled($this->record?->slug)),

            ActionGroup::make([
                DeleteAction::make()
                    ->label('Hapus Editorial'),
            ])
                ->label('Lainnya')
                ->icon('heroicon-o-ellipsis-vertical')
                ->color('gray'),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['content'] = app(InsightFootnoteService::class)->forEditor($this->getRecord());
        $data['status'] = InsightResource::normalizeStatusForDisplay($data['status'] ?? null);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = auth()->user();

        $data['updated_by'] = $user?->id;
        $data['status'] = $this->record->status->value;
        $locked = Insight::query()->lockForUpdate()->findOrFail($this->record->id);
        $this->footnoteOriginal = $locked->load('footnotes');
        if ($locked->published_at || $locked->status->value === 'published') {
            $data['slug'] = $locked->slug;
        }
        $data = InsightResource::prepareFormDataForPersistence($data);
        app(InsightFootnoteService::class)->validate((string) ($data['content'] ?? ''), $locked);
        app(InsightRevisionService::class)->capture($locked);

        return $data;
    }

    protected function afterSave(): void
    {
        app(InsightFootnoteService::class)->sync($this->getRecord(), $this->footnoteOriginal);

        $this->record = Insight::query()->findOrFail($this->getRecord()->getKey());
        $this->form->model($this->record);
        $this->fillForm();
    }
}
