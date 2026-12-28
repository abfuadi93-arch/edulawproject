<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\LegalField;
use App\Support\PublicContentIndexability;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(string $slug): View
    {
        $author = Author::query()
            ->publicProfile()
            ->where('slug', $slug)
            ->with('user')
            ->firstOrFail();

        $totalInsights = $author->insights()
            ->published()
            ->count();

        $insights = $author->insights()
            ->with(['categoryRelation'])
            ->published()
            ->orderByDesc('published_at')
            ->latest('insights.id')
            ->take(4)
            ->get();

        $totalPublications = $author->publications()
            ->published()
            ->count();

        $publications = $author->publications()
            ->with(['type'])
            ->published()
            ->orderByDesc('published_at')
            ->latest('publications.id')
            ->take(3)
            ->get();

        $focusTopics = LegalField::query()
            ->where('is_active', true)
            ->withCount(['insights as author_insights_count' => fn ($query) => $query
                ->published()
                ->whereHas('authors', fn ($authorQuery) => $authorQuery->whereKey($author->getKey()))])
            ->orderByDesc('author_insights_count')
            ->orderBy('sort_order')
            ->get()
            ->where('author_insights_count', '>', 0)
            ->take(6)
            ->pluck('name');

        return view('profiles.show', [
            'author' => $author,
            'insights' => $insights,
            'totalInsights' => $totalInsights,
            'publications' => $publications,
            'totalPublications' => $totalPublications,
            'focusTopics' => $focusTopics,
            'isIndexable' => PublicContentIndexability::author($author, $totalInsights, $totalPublications),
        ]);
    }
}
