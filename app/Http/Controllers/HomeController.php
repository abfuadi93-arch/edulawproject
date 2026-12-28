<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Insight;
use App\Models\LegalField;
use App\Models\Multimedia;
use App\Models\Opportunity;
use App\Models\Program;
use App\Models\Publication;
use App\Models\SiteMetric;
use App\Support\EdulawSite;
use App\Support\PopularInsights;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        // Tulisan terbaru tampil di layar pertama; Pilihan Editor dan daftar di bawahnya tidak mengulangnya.
        $insights = fn () => Insight::with(['categoryRelation', 'authors.user', 'tags'])
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        $leadInsight = $insights()->first();
        $featuredInsight = $insights()->featured()->whereKeyNot($leadInsight?->id)->first();
        $latestInsights = $insights()
            ->whereKeyNot(array_filter([$leadInsight?->id, $featuredInsight?->id]))
            ->limit($featuredInsight ? 7 : 8)
            ->get();

        $featuredInsight ??= $latestInsights->shift();

        // Daftar samping melewati tulisan yang sudah tampil; tanpa data kunjungan, tulisan berikutnya dipakai.
        $companionInsights = collect([$featuredInsight])->concat($latestInsights)->filter()->take(3)->values();
        $shownInsightIds = $companionInsights->pluck('id')->push($leadInsight?->id)->all();
        $popularInsights = PopularInsights::forHome($shownInsightIds);
        $hasPopularInsights = $popularInsights->isNotEmpty();

        if (! $hasPopularInsights) {
            $popularInsights = $latestInsights->whereNotIn('id', $shownInsightIds)->take(5)->values();
        }

        $homeTopics = LegalField::query()->publiclyListed()->get()->map(fn (LegalField $field): array => [
            'name' => $field->name,
            'url' => route('insights.index', ['archive' => 'latest', 'bidang' => $field->slug]).'#insight-archive',
            'count' => (int) $field->published_insights_count,
        ]);

        $latestPublications = Publication::with(['type', 'authors.user', 'tags'])
            ->published()
            ->orderByDesc('featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(2)
            ->get();

        $today = now()->toDateString();

        $latestPrograms = Program::with('categoryRelation')
            ->visible()
            ->active()
            ->orderByDesc('featured')
            ->orderByRaw(
                'CASE WHEN event_date <= ? AND COALESCE(end_date, event_date) >= ? THEN 0 ELSE 1 END',
                [$today, $today],
            )
            ->orderByRaw('CASE WHEN event_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('event_date')
            ->orderByDesc('id')
            ->limit(2)
            ->get();

        $hasActivePrograms = $latestPrograms->isNotEmpty();

        if (! $hasActivePrograms) {
            $latestPrograms = Program::with('categoryRelation')
                ->visible()
                ->archived()
                ->orderByRaw('CASE WHEN COALESCE(end_date, event_date) IS NULL THEN 1 ELSE 0 END')
                ->orderByRaw('COALESCE(end_date, event_date) DESC')
                ->orderByDesc('id')
                ->limit(2)
                ->get();
        }

        $latestOpportunities = Opportunity::query()
            ->active()
            ->withExternalLink()
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline')
            ->orderByDesc('featured')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        $homepageFeaturedMultimedia = Multimedia::query()
            ->published()
            ->youtubeVideos()
            ->whereNotNull('media_url')
            ->where('media_url', '!=', '')
            ->orderByDesc('featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();
        $credibilityStats = collect([
            [
                'label' => 'Tulisan Terbit',
                'value' => Insight::query()->published()->count(),
            ],
            [
                'label' => 'Program Edulaw',
                'value' => Program::publicCount(),
            ],
            [
                'label' => 'Peserta',
                'value' => SiteMetric::publicValue(SiteMetric::PARTICIPANTS),
            ],
            [
                'label' => 'Kontributor Aktif',
                'value' => Author::query()
                    ->publicProfile()
                    ->visibleInContributorSection()
                    ->withPublicContribution()
                    ->count(),
            ],
        ])->whereNotNull('value')->values();

        $homeHero = EdulawSite::block('home.hero');
        $sharedCta = EdulawSite::block('shared.cta');

        return view('home', compact(
            'leadInsight',
            'featuredInsight',
            'latestInsights',
            'companionInsights',
            'popularInsights',
            'hasPopularInsights',
            'homeTopics',
            'latestPublications',
            'latestPrograms',
            'hasActivePrograms',
            'latestOpportunities',
            'homepageFeaturedMultimedia',
            'credibilityStats',
            'homeHero',
            'sharedCta',
        ));
    }
}
