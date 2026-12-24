<?php

namespace App\Filament\Resources\ProgramSubscribers\Pages;

use App\Filament\Resources\Concerns\HasEdulawListPage;
use App\Filament\Resources\ProgramSubscribers\ProgramSubscriberResource;
use App\Models\ProgramSubscriber;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListProgramSubscribers extends ListRecords
{
    use HasEdulawListPage;

    protected static string $resource = ProgramSubscriberResource::class;

    protected function getListDescription(): string
    {
        return 'Orang yang minta diberi tahu saat program berikutnya dibuka. Sertakan tautan berhenti berlangganan di setiap email.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Ekspor CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn (): StreamedResponse => $this->exportActive()),
        ];
    }

    public function exportActive(): StreamedResponse
    {
        abort_unless(ProgramSubscriberResource::canViewAny(), 403);

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['email', 'tanggal_persetujuan', 'tautan_berhenti'], escape: '');

            ProgramSubscriber::query()->active()->orderBy('id')->each(function (ProgramSubscriber $subscriber) use ($handle): void {
                // Awali dengan apostrof agar aplikasi spreadsheet tidak membaca email sebagai rumus.
                $email = preg_match('/^[=+\-@\t\r]/', $subscriber->email) ? "'".$subscriber->email : $subscriber->email;
                fputcsv($handle, [$email, $subscriber->consented_at->toDateTimeString(), $subscriber->unsubscribeUrl()], escape: '');
            });

            fclose($handle);
        }, 'peminat-program-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
