<?php

namespace App\Support;

use App\Models\Insight;
use App\Models\PageVisit;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class PopularInsights
{
    /** @return Collection<int, Insight> */
    public static function get(string $period = 'all', int $limit = 5): Collection
    {
        return self::load(self::visitsBySlug($period), $limit);
    }

    /**
     * Beranda paling sering dibuka, jadi hitungan kunjungannya disimpan 15 menit.
     *
     * @param  array<int, int|null>  $exceptIds
     * @return Collection<int, Insight>
     */
    public static function forHome(array $exceptIds = [], int $limit = 5): Collection
    {
        $visits = Cache::remember('home.popular-insights', now()->addMinutes(15), fn (): array => self::visitsBySlug('all')->take(30)->all());

        return self::load(collect($visits), 30)->whereNotIn('id', array_filter($exceptIds))->take($limit)->values();
    }

    /** @return Collection<string, int> */
    private static function visitsBySlug(string $period): Collection
    {
        $now = now();
        $start = match ($period) {
            'today' => $now->copy()->startOfDay(),
            'week' => $now->copy()->startOfWeek(CarbonInterface::MONDAY),
            'month' => $now->copy()->startOfMonth(),
            default => null,
        };

        return PageVisit::query()
            ->selectRaw('path, COUNT(*) as visit_count')
            ->where('route_name', 'insights.show')
            ->where('status_code', 200)
            ->where('method', 'GET')
            ->when($start, fn ($query) => $query->since($start))
            ->where('visited_at', '<=', $now)
            ->groupBy('path')
            ->orderByDesc('visit_count')
            ->get()
            ->groupBy(fn (PageVisit $visit): string => Str::afterLast(rtrim(rawurldecode($visit->path), '/'), '/'))
            ->map(fn (Collection $visits): int => (int) $visits->sum('visit_count'))
            ->sortDesc();
    }

    /**
     * @param  Collection<string, int>  $visitsBySlug
     * @return Collection<int, Insight>
     */
    private static function load(Collection $visitsBySlug, int $limit): Collection
    {
        if ($visitsBySlug->isEmpty()) {
            return collect();
        }

        return Insight::query()
            ->with(['categoryRelation', 'authors.user'])
            ->published()
            ->whereIn('slug', $visitsBySlug->keys()->map(fn ($slug): string => (string) $slug)->all())
            ->get()
            ->each(fn (Insight $insight) => $insight->setAttribute('visit_count', $visitsBySlug->get($insight->slug)))
            ->sort(fn (Insight $a, Insight $b): int => ($b->visit_count <=> $a->visit_count) ?: ($a->id <=> $b->id))
            ->take($limit)
            ->values();
    }
}
