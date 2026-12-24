<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LegalField extends Model
{
    protected $fillable = ['name', 'slug', 'sort_order', 'is_active'];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function insights(): BelongsToMany
    {
        return $this->belongsToMany(Insight::class, 'insight_legal_field')->withTimestamps();
    }

    /** Bidang yang diaktifkan dan memiliki tulisan terbit. */
    public function scopePubliclyListed(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereHas('insights', fn (Builder $insights) => $insights->published())
            ->withCount(['insights as published_insights_count' => fn (Builder $insights) => $insights->published()])
            ->orderBy('sort_order')
            ->orderBy('name');
    }
}
