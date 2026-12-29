<?php

namespace App\Filament\Widgets;

use App\Models\PageVisit;
use App\Models\Program;
use App\Models\Publication;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ContentPerformanceWidget extends Widget
{
    protected string $view = 'filament.widgets.content-performance';

    protected int|string|array $columnSpan = [
        'md' => 6,
        'xl' => 12,
    ];

    protected static ?int $sort = 20;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        $user = auth()->user();

        return (bool) $user && collect([
            'view publications',
            'view programs',
        ])->contains(fn (string $permission): bool => $user->can($permission));
    }

    protected function getViewData(): array
    {
        $user = auth()->user();
        $scope = collect([
            'publications' => $user?->can('view publications') ?? false,
            'programs' => $user?->can('view programs') ?? false,
        ]);
        $cacheKey = 'dashboard.content-performance.v4.'.sha1($scope->toJson());

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($scope): array {
            $items = collect();

            if ($scope['publications']) {
                $items->push($this->topPublication());
            }

            if ($scope['programs']) {
                $items->push($this->topProgram());
            }

            return ['items' => $items->values()->all()];
        });
    }

    private function topPublication(): array
    {
        return $this->topVisitedContent(
            label: 'Publikasi terbanyak diunduh',
            routeName: 'publications.download',
            model: Publication::class,
            titleColumn: 'title',
            tone: 'green',
            icon: 'heroicon-o-document-text',
            urlResolver: fn (Publication $publication): string => route('publications.show', $publication->slug),
            metricLabel: 'unduhan',
        );
    }

    private function topProgram(): array
    {
        return $this->topVisitedContent(
            label: 'Program terpopuler',
            routeName: 'programs.show',
            model: Program::class,
            titleColumn: 'name',
            tone: 'orange',
            icon: 'heroicon-o-academic-cap',
            urlResolver: fn (Program $program): string => route('programs.show', $program->slug),
        );
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function topVisitedContent(
        string $label,
        string $routeName,
        string $model,
        string $titleColumn,
        string $tone,
        string $icon,
        callable $urlResolver,
        string $metricLabel = 'kunjungan',
    ): array {
        $visit = PageVisit::query()
            ->selectRaw('path, COUNT(*) as views')
            ->where('route_name', $routeName)
            ->audience()
            ->where('visited_at', '>=', now()->subDays(30)->startOfDay())
            ->groupBy('path')
            ->orderByDesc('views')
            ->first();

        if (! $visit) {
            return $this->emptyItem($label, $tone, $icon);
        }

        $segments = Str::of($visit->path)
            ->trim('/')
            ->explode('/')
            ->filter()
            ->values();
        $slug = $routeName === 'publications.download'
            ? $segments->get($segments->count() - 2)
            : $segments->last();

        if (blank($slug)) {
            return $this->emptyItem($label, $tone, $icon);
        }

        $record = $model::query()
            ->where('slug', $slug)
            ->first();

        if (! $record) {
            return $this->emptyItem($label, $tone, $icon);
        }

        return [
            'label' => $label,
            'title' => $record->{$titleColumn},
            'metric' => number_format((int) $visit->views, 0, ',', '.').' '.$metricLabel,
            'tone' => $tone,
            'icon' => $icon,
            'url' => $urlResolver($record),
            'isEmpty' => false,
        ];
    }

    private function emptyItem(string $label, string $tone, string $icon): array
    {
        return [
            'label' => $label,
            'title' => 'Belum ada data',
            'metric' => 'Menunggu data yang valid',
            'tone' => $tone,
            'icon' => $icon,
            'url' => null,
            'isEmpty' => true,
        ];
    }
}
