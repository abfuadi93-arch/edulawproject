<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Insights\InsightResource;
use App\Support\WritingGuide;
use Filament\Widgets\Widget;

class WritingGuideWidget extends Widget
{
    protected string $view = 'filament.widgets.writing-guide';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = -80;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('create insights');
    }

    protected function getViewData(): array
    {
        return [
            'items' => WritingGuide::items(),
            // Penulis langsung melihat isinya; pengelola editorial cukup membukanya saat perlu.
            'open' => ! InsightResource::canManageEditorialWorkflow(),
        ];
    }
}
