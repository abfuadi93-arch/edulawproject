<?php

namespace App\Services;

use App\Models\Insight;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Tag bersama lebih dahulu, lalu bidang, kategori, dan terakhir tulisan terbaru. */
class RelatedInsights
{
    public function for(Insight $insight, int $limit = 3): Collection
    {
        $ids = $this->rankedByTags($insight)->take($limit);
        $fieldIds = $insight->legalFields->modelKeys();

        $fallbacks = [
            $fieldIds === [] ? null : fn (Builder $query) => $query->whereHas('legalFields', fn (Builder $fields) => $fields->whereKey($fieldIds)),
            $insight->insight_category_id ? fn (Builder $query) => $query->where('insight_category_id', $insight->insight_category_id) : null,
            fn (Builder $query) => $query,
        ];

        foreach (array_filter($fallbacks) as $constraint) {
            if ($ids->count() >= $limit) {
                break;
            }

            $ids = $ids->concat(
                Insight::query()
                    ->published()
                    ->whereKeyNot($insight->getKey())
                    ->whereNotIn('id', $ids->all())
                    ->tap($constraint)
                    ->orderByDesc('published_at')
                    ->orderByDesc('id')
                    ->limit($limit - $ids->count())
                    ->pluck('id'),
            );
        }

        $insights = Insight::query()->with(['categoryRelation', 'authors.user'])->findMany($ids->all())->keyBy('id');

        return $ids->map(fn (int $id): ?Insight => $insights->get($id))->filter()->values();
    }

    /** Tag yang dipakai banyak tulisan diberi bobot lebih kecil. */
    private function rankedByTags(Insight $insight): Collection
    {
        $tagIds = $insight->tags->modelKeys();

        if ($tagIds === []) {
            return collect();
        }

        $links = DB::table('insight_tag')
            ->whereIn('tag_id', $tagIds)
            ->whereIn('insight_id', Insight::query()->published()->select('id'))
            ->get(['insight_id', 'tag_id']);
        $weights = $links->countBy('tag_id')->map(fn (int $uses): float => 1 / log($uses + 1, 2));
        $scores = $links
            ->reject(fn (object $link): bool => (int) $link->insight_id === (int) $insight->getKey())
            ->groupBy('insight_id')
            ->map(fn (Collection $shared): float => round($shared->sum(fn (object $link): float => $weights[$link->tag_id]), 6));

        return Insight::query()
            ->whereKey($scores->keys()->all())
            ->get(['id', 'published_at'])
            ->sort(fn (Insight $a, Insight $b): int => [$scores[$b->id], $b->published_at, $b->id] <=> [$scores[$a->id], $a->published_at, $a->id])
            ->pluck('id')
            ->values();
    }
}
