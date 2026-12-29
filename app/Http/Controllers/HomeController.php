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
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const FEATURED_DAYS = 30;

    private const HERO_COUNT = 5;

    private const LATEST_COUNT = 3;

    private const FIELD_ARTICLES = 3;

    public function index(): View
    {
        $insights = fn () => Insight::with(['categoryRelation', 'authors.user'])
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        // Pilihan Editor yang sudah lama diganti tulisan terbaru agar pembuka beranda tidak tampak basi.
        $picks = $insights()->featured()->where('published_at', '>=', now()->subDays(self::FEATURED_DAYS))->limit(self::HERO_COUNT)->get();
        $heroPickIds = $picks->modelKeys();
        $heroInsights = $picks->concat($insights()->whereKeyNot($heroPickIds)->limit(self::HERO_COUNT - $picks->count())->get());
        $heroSlides = $heroInsights->toBase();
        foreach (config('edulaw.hero_photos', []) as $photo) {
            $heroSlides->splice($photo['after'], 0, [$photo]);
        }
        $latestInsights = $insights()->whereKeyNot($heroInsights->modelKeys())->limit(self::LATEST_COUNT)->get();
        $homeFields = $this->fields([...$heroInsights->modelKeys(), ...$latestInsights->modelKeys()]);

        $latestPublications = Publication::with(['type', 'authors.user', 'tags'])
            ->published()
            ->orderByDesc('featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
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

        // Empat peluang agar kolomnya setinggi Riset dan Program.
        $latestOpportunities = Opportunity::query()
            ->active()
            ->withExternalLink()
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline')
            ->orderByDesc('featured')
            ->orderByDesc('id')
            ->limit(4)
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
            'heroInsights',
            'heroSlides',
            'heroPickIds',
            'latestInsights',
            'homeFields',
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

    /**
     * Tiga tulisan terbaru tiap bidang hukum, diambil sekali untuk semua bidang.
     *
     * @param  array<int, int>  $shownIds
     * @return Collection<int, array{name: string, slug: string, url: string, items: Collection<int, Insight>}>
     */
    private function fields(array $shownIds): Collection
    {
        $insights = Insight::query()
            ->select(['id', 'title', 'slug', 'cover_image', 'published_at'])
            ->with(['authors.user', 'legalFields:id'])
            ->published()
            ->whereNotIn('id', $shownIds)
            ->whereHas('legalFields')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        return LegalField::query()->publiclyListed()->get()
            ->map(fn (LegalField $field): array => [
                'name' => $field->name,
                'slug' => $field->slug,
                'url' => route('insights.index', ['bidang' => $field->slug]).'#insight-archive',
                'items' => $insights->filter(fn (Insight $insight): bool => $insight->legalFields->contains($field->id))->take(self::FIELD_ARTICLES)->values(),
            ])
            ->filter(fn (array $field): bool => $field['items']->isNotEmpty())
            ->values();
    }
}
