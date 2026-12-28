<?php

namespace App\Services;

use App\Models\Insight;
use App\Models\InsightContentRevision;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class InsightRevisionService
{
    public const FIELDS = ['title', 'excerpt', 'content', 'article_format', 'key_points', 'disclosure', 'cover_image', 'seo_title', 'seo_description', 'og_image'];

    public function capture(Insight $insight): ?InsightContentRevision
    {
        if (! $insight->published_at && $insight->status->value !== 'published') {
            return null;
        }

        return InsightContentRevision::create([
            'insight_id' => $insight->id,
            'actor_id' => auth()->id(),
            'snapshot' => [
                'article' => collect($insight->getAttributes())->only(self::FIELDS)->all(),
                'footnotes' => $insight->footnotes()->get()->map->only(['uuid', 'content', 'sort_order'])->all(),
            ],
        ]);
    }

    public function restore(Insight $insight, InsightContentRevision $revision, User $actor): void
    {
        Gate::forUser($actor)->authorize('update', $insight);
        abort_unless($revision->insight_id === $insight->id, 404);
        DB::transaction(function () use ($insight, $revision, $actor): void {
            $record = Insight::query()->lockForUpdate()->findOrFail($insight->id);
            $this->capture($record); // Keep the version being replaced, too.
            $record->setRawAttributes(array_merge($record->getAttributes(), $revision->snapshot['article']));
            $record->updated_by = $actor->id;
            $record->save();
            // This is an explicit, confirmed restoration of the complete pair.
            $record->footnotes()->delete();
            foreach ($revision->snapshot['footnotes'] as $note) {
                $record->footnotes()->create($note);
            }
        });
    }
}
