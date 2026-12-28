<?php

namespace App\Http\Controllers;

use App\Enums\ArticleType;
use App\Models\Author;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\LegalField;
use App\Models\PageVisit;
use App\Models\Tag;
use App\Services\RelatedInsights;
use App\Support\InsightAdsEligibility;
use App\Support\PublicContentQuality;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InsightController extends Controller
{
    private const ITEMS_PER_PAGE = 12;

    /** Editorial Utama kembali ke tulisan terbaru setelah masa ini agar halaman tidak tampak basi. */
    private const FEATURED_DAYS = 30;

    private const CATEGORY_PAGES = [
        'law-governance' => [
            'name' => 'Law & Governance',
            'title' => 'Law & Governance: Hukum, Negara, dan Tata Kelola',
            'seo_title' => 'Law & Governance: Hukum dan Tata Kelola',
            'seo_description' => 'Analisis hukum, konstitusi, kebijakan publik, demokrasi, dan tata kelola pemerintahan untuk memahami hubungan negara dengan masyarakat.',
            'introduction' => 'Kanal Law & Governance membahas hubungan antara hukum, kekuasaan, institusi negara, dan kepentingan publik. Di sini, pembaca dapat mengikuti analisis mengenai konstitusi, demokrasi, kebijakan publik, administrasi pemerintahan, pembentukan regulasi, serta akuntabilitas lembaga negara. Setiap tulisan disusun untuk membantu pembaca memahami bukan hanya bunyi aturan, tetapi juga alasan kebijakan dibuat, cara kewenangan dijalankan, dan dampaknya terhadap kehidupan masyarakat. Kanal ini relevan bagi mahasiswa, akademisi, praktisi, pengelola organisasi, maupun warga yang ingin membaca persoalan hukum tata negara dan tata kelola secara lebih kontekstual. Artikel-artikel di dalamnya menghubungkan perkembangan regulasi dengan prinsip negara hukum, perlindungan hak, partisipasi publik, dan kualitas pengambilan keputusan. Dengan pendekatan yang jernih dan berbasis sumber, Law & Governance menjadi ruang untuk menilai bagaimana hukum bekerja dalam praktik serta bagaimana tata kelola dapat diperkuat agar lebih terbuka, adil, dan bertanggung jawab.',
            'aliases' => ['law governance', 'law and governance', 'constitution governance', 'constitution and governance', 'kebijakan publik'],
        ],
        'legal-101' => [
            'name' => 'Legal 101',
            'title' => 'Legal 101: Memahami Dasar-Dasar Hukum',
            'seo_title' => 'Legal 101: Panduan Dasar-Dasar Hukum',
            'seo_description' => 'Panduan dasar hukum dengan bahasa yang mudah dipahami, mulai dari konsep, hak, prosedur, hingga istilah penting dalam kehidupan sehari-hari.',
            'introduction' => 'Legal 101 adalah kanal pengantar untuk memahami konsep dan mekanisme hukum yang sering dijumpai dalam kehidupan sehari-hari. Pembahasannya dirancang dengan bahasa yang mudah diikuti tanpa menghilangkan ketepatan istilah dan konteks hukumnya. Pembaca dapat mempelajari dasar negara hukum, hierarki peraturan, hak dan kewajiban warga, proses peradilan, kontrak, perlindungan konsumen, hingga cara membaca dokumen atau persoalan hukum secara lebih sistematis. Kanal ini cocok bagi pelajar, mahasiswa lintas disiplin, komunitas, pelaku usaha, dan masyarakat umum yang ingin membangun fondasi literasi hukum sebelum mendalami isu yang lebih kompleks. Setiap artikel berusaha menjawab pertanyaan mendasar: aturan apa yang berlaku, siapa yang berwenang, hak apa yang dilindungi, dan langkah apa yang dapat dipertimbangkan. Legal 101 tidak menggantikan nasihat hukum profesional, tetapi menyediakan pengetahuan awal yang membantu pembaca mengenali masalah, memahami istilah, dan mengambil keputusan secara lebih sadar.',
            'aliases' => ['legal 101', 'law 101', 'dasar hukum', 'hukum dasar', 'literasi hukum dasar'],
        ],
        'regulatory-update' => [
            'name' => 'Regulatory Update',
            'title' => 'Regulatory Update: Perkembangan Regulasi Terkini',
            'seo_title' => 'Regulatory Update: Perkembangan Regulasi',
            'seo_description' => 'Ikuti perkembangan regulasi terbaru beserta konteks, perubahan utama, dan dampaknya bagi masyarakat, institusi, serta praktik hukum.',
            'introduction' => 'Regulatory Update menyajikan perkembangan peraturan dan kebijakan terbaru dengan penjelasan mengenai konteks, perubahan utama, serta konsekuensinya. Kanal ini membantu pembaca mengikuti regulasi tanpa harus berhenti pada nomor, tanggal, atau judul peraturan. Setiap tulisan menyoroti persoalan yang hendak dijawab, ruang lingkup pengaturan, pihak yang terdampak, hubungan dengan aturan sebelumnya, dan hal-hal yang perlu diperhatikan dalam penerapannya. Pembahasan mencakup peraturan perundang-undangan, kebijakan pemerintah, putusan penting, pedoman lembaga, serta perubahan tata kelola yang relevan bagi publik. Kanal ini ditujukan bagi praktisi, peneliti, mahasiswa, organisasi masyarakat, pelaku usaha, dan warga yang membutuhkan pemahaman awal secara cepat namun tetap bertanggung jawab. Dengan menghubungkan teks regulasi dan dampak praktisnya, Regulatory Update membantu pembaca menilai apakah suatu perubahan memperluas perlindungan, menambah kewajiban, mengubah prosedur, atau memunculkan persoalan implementasi yang perlu diawasi.',
            'aliases' => ['regulatory update', 'regulation update', 'regulasi', 'pembaruan regulasi'],
        ],
        'edulaw-insight' => [
            'name' => 'Edulaw Insight',
            'title' => 'Edulaw Insight: Analisis Hukum untuk Publik',
            'seo_title' => 'Edulaw Insight: Analisis Hukum untuk Publik',
            'seo_description' => 'Baca analisis hukum Edulaw Project mengenai isu aktual, putusan, kebijakan, dan persoalan publik berdasarkan riset serta argumentasi yang jernih.',
            'introduction' => 'Edulaw Insight merupakan ruang analisis utama Edulaw Project untuk membaca persoalan hukum yang berkembang di tengah masyarakat. Kanal ini memadukan riset, penalaran hukum, konteks kebijakan, dan perhatian terhadap dampak sosial agar isu yang kompleks dapat dipahami secara lebih utuh. Tulisan dapat membahas putusan pengadilan, perdebatan konstitusional, perubahan kebijakan, hak warga, perkembangan institusi, maupun hubungan hukum dengan teknologi, ekonomi, dan kehidupan publik. Setiap artikel diarahkan untuk menghadirkan argumentasi yang jelas, sumber yang dapat ditelusuri, serta sudut pandang yang berguna bagi pembaca. Kanal ini ditujukan bagi siapa pun yang membutuhkan pemahaman lebih mendalam daripada ringkasan berita, termasuk mahasiswa, peneliti, praktisi, organisasi, dan masyarakat umum. Melalui Edulaw Insight, pembaca diajak melihat apa masalah hukumnya, mengapa isu tersebut penting, bagaimana aturan dan putusan dapat ditafsirkan, serta konsekuensi yang mungkin muncul bagi kebijakan dan perlindungan hak.',
            'aliases' => ['edulaw insight', 'insight', 'editorial', 'legal insight', 'legal editorial', 'opini hukum', 'riset hukum'],
        ],
    ];

    private const LEGACY_SLUG_REDIRECTS = [
        'worklife-balance-di-era-hustle-culture-menakar-perlindungan-hukum-terhadap-hak-atas-kesehatan-mental' => 'work-life-balance-di-era-hustle-culture-menakar-perlindungan-hukum-terhadap-hak-atas-kesehatan-mental',
    ];

    public function index(Request $request): View|RedirectResponse
    {
        $category = $request->query('category');
        $author = $request->query('author');
        $tag = $request->query('tag');
        $selectedField = $request->filled('bidang')
            ? LegalField::query()->where('is_active', true)->where('slug', $request->string('bidang')->toString())->firstOrFail()
            : null;
        $selectedType = $request->filled('jenis')
            ? ArticleType::tryFrom($request->string('jenis')->toString()) ?? abort(404)
            : null;
        $legalFields = LegalField::query()->publiclyListed()->get();
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 150);
        $featuredOnly = $request->boolean('featured');
        $sort = in_array($request->query('sort'), ['latest', 'oldest', 'title'], true)
            ? (string) $request->query('sort')
            : 'latest';

        if ($destination = $this->legacyCategoryDestination($request)) {
            return redirect($destination, 301);
        }

        $query = Insight::query()
            ->with(['categoryRelation', 'authors.user'])
            ->published()
            ->when($category, fn ($query) => $query->whereHas('categoryRelation', fn ($categoryQuery) => $categoryQuery->where('slug', $category)))
            ->when($author, fn ($query) => $query->whereHas('authors', fn ($authorQuery) => $authorQuery->where('slug', $author)))
            ->when(filled($tag), fn ($query) => $query->whereHas('tags', fn ($tagQuery) => $tagQuery->where('slug', $tag)))
            ->when($selectedField, fn ($query) => $query->whereHas('legalFields', fn ($fieldQuery) => $fieldQuery->whereKey($selectedField->getKey())))
            ->when($selectedType, fn ($query) => $query->where('article_type', $selectedType->value))
            ->when($featuredOnly, fn ($query) => $query->featured())
            ->when($search !== '', fn ($query) => $query->search($search));

        $latestInsights = Insight::query()
            ->with(['categoryRelation', 'authors.user'])
            ->published()
            ->orderByDesc('published_at')
            ->latest('id')
            ->take(40)
            ->get();

        $featuredMain = Insight::query()
            ->with(['categoryRelation', 'authors.user'])
            ->published()
            ->featured()
            ->where('published_at', '>=', now()->subDays(self::FEATURED_DAYS))
            ->orderByDesc('published_at')
            ->latest('id')
            ->first() ?: $latestInsights->first();

        $featuredEditorials = collect([$featuredMain])
            ->filter()
            ->concat($latestInsights->whereNotIn('id', [$featuredMain?->id])->take(2))
            ->unique('id')
            ->take(3)
            ->values();

        $shownIds = $featuredEditorials->pluck('id')->filter()->values();
        $editorialPicks = $this->editorialPicks($shownIds->all());

        $insightChannels = $legalFields->map(fn (LegalField $field): array => [
            'label' => $field->name,
            'field' => $field,
            'category' => null,
            'article_count' => (int) $field->published_insights_count,
            'url' => route('insights.index', ['bidang' => $field->slug]),
        ]);
        $categorySections = $legalFields->map(fn (LegalField $field): array => [
            'title' => $field->name,
            'description' => null,
            'article_count' => (int) $field->published_insights_count,
            'items' => $field->insights()->published()->latest('published_at')->latest('id')->take(1)->get(),
            'url' => route('insights.index', ['bidang' => $field->slug]).'#insight-archive',
        ]);

        $latestEditorials = $latestInsights
            ->whereNotIn('id', [$featuredMain?->id])
            ->take(4)
            ->values();

        $popularPeriod = in_array($request->query('popular_period'), ['today', 'week', 'month', 'all'], true)
            ? $request->query('popular_period')
            : 'all';
        $popularInsights = $this->popularInsights($popularPeriod);

        $query = $query->when($search !== '', fn ($query) => $query->orderBySearchRelevance($search));

        $query = match ($sort) {
            'oldest' => $query->orderBy('published_at')->orderBy('id'),
            'title' => $query->orderBy('title')->orderBy('id'),
            default => $query->orderByDesc('published_at')->latest('id'),
        };

        $insights = $query
            ->paginate(self::ITEMS_PER_PAGE)
            ->withQueryString();

        abort_if($insights->currentPage() > $insights->lastPage(), 404);

        return view('insights.index', [
            'latestInsights' => $latestInsights,
            'featuredEditorials' => $featuredEditorials,
            'editorialPicks' => $editorialPicks,
            'categorySections' => $categorySections,
            'latestEditorials' => $latestEditorials,
            'popularEditorials' => $popularInsights->take(5)->values(),
            'popularPeriod' => $popularPeriod,
            'popularHasViews' => $popularInsights->isNotEmpty(),
            'insightChannels' => $insightChannels,
            'popularInsights' => $popularInsights,
            'popularTags' => $this->popularTags(),
            'editorialContributors' => $this->editorialContributors(),
            'insights' => $insights,
            'publishedEditorialCount' => Insight::query()->published()->count(),
            'editorialCategoryCount' => $legalFields->count(),
            'selectedCategory' => $category,
            'selectedAuthor' => $author,
            'selectedTag' => $tag,
            'selectedField' => $selectedField,
            'selectedType' => $selectedType,
            'legalFields' => $legalFields,
            'selectedTagName' => filled($tag) ? Tag::query()->where('slug', $tag)->value('name') : null,
            'search' => $search,
            'featuredOnly' => $featuredOnly,
            'selectedSort' => $sort,
            'showFilteredArchive' => $search !== '' || filled($category) || filled($author) || filled($tag) || $selectedField || $selectedType || $featuredOnly || $request->filled('archive') || (int) $request->query('page', 1) > 1,
        ]);
    }

    public function category(Request $request, string $categorySlug): View
    {
        $definition = self::CATEGORY_PAGES[$categorySlug] ?? abort(404);
        $categories = InsightCategory::query()
            ->where('is_active', true)
            ->withCount([
                'insights as published_insights_count' => fn ($query) => $query->published(),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $category = $this->resolveInsightCategory($categories, $definition['aliases']);

        $insights = Insight::query()
            ->with(['categoryRelation', 'authors.user'])
            ->published()
            ->when(
                $category,
                fn ($query) => $query->where('insight_category_id', $category->id),
                fn ($query) => $query->whereRaw('1 = 0'),
            )
            ->orderByDesc('published_at')
            ->latest('id')
            ->paginate(self::ITEMS_PER_PAGE);

        abort_if($insights->currentPage() > $insights->lastPage(), 404);

        $currentPage = $insights->currentPage();
        $categoryUrl = route('insights.categories.show', $categorySlug);
        $canonicalUrl = $categoryUrl
            .($currentPage > 1 ? '?page='.$currentPage : '');
        $previousPageUrl = $currentPage > 1
            ? $categoryUrl.($currentPage > 2 ? '?page='.($currentPage - 1) : '')
            : null;
        $nextPageUrl = $currentPage < $insights->lastPage()
            ? $categoryUrl.'?page='.($currentPage + 1)
            : null;
        $relatedCategories = collect(self::CATEGORY_PAGES)
            ->except($categorySlug)
            ->map(fn (array $related, string $slug): array => [
                ...$related,
                'slug' => $slug,
                'url' => route('insights.categories.show', $slug),
                'article_count' => (int) ($this->resolveInsightCategory($categories, $related['aliases'])?->published_insights_count ?? 0),
            ])
            ->values();

        return view('insights.category', [
            'definition' => $definition,
            'category' => $category,
            'categorySlug' => $categorySlug,
            'insights' => $insights,
            'canonicalUrl' => $canonicalUrl,
            'previousPageUrl' => $previousPageUrl,
            'nextPageUrl' => $nextPageUrl,
            'relatedCategories' => $relatedCategories,
            'isIndexable' => $insights->total() > 0,
        ]);
    }

    public function show(Request $request, RelatedInsights $relatedInsightFinder, string $slug): View|RedirectResponse
    {
        if (array_key_exists($slug, self::LEGACY_SLUG_REDIRECTS)) {
            return redirect()->route('insights.show', ['slug' => self::LEGACY_SLUG_REDIRECTS[$slug]], 301);
        }

        $insight = Insight::query()
            ->with(['categoryRelation', 'authors.user', 'tags', 'legalFields', 'creator', 'reviewer', 'assignedEditor', 'footnotes'])
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedInsights = $relatedInsightFinder->for($insight);

        return view('insights.show', [
            'insight' => $insight,
            'relatedInsights' => $relatedInsights,
            'categoryUrl' => route('insights.index', ['jenis' => $insight->article_type?->value]),
            'isIndexable' => PublicContentQuality::insight($insight),
            'showAds' => InsightAdsEligibility::allows($insight, $request),
        ]);
    }

    private function editorialPicks(array $excludedIds = []): Collection
    {
        $excludedIds = collect($excludedIds)
            ->filter()
            ->unique()
            ->values()
            ->all();

        return Insight::query()
            ->with(['categoryRelation', 'authors.user'])
            ->published()
            ->editorPick()
            ->whereNotIn('id', $excludedIds)
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->latest('id')
            ->take(4)
            ->get();
    }

    private function popularInsights(string $period = 'all'): Collection
    {
        $now = now();
        $start = match ($period) {
            'today' => $now->copy()->startOfDay(),
            'week' => $now->copy()->startOfWeek(CarbonInterface::MONDAY),
            'month' => $now->copy()->startOfMonth(),
            default => null,
        };

        $visitsBySlug = PageVisit::query()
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
            ->map(fn (Collection $visits): int => (int) $visits->sum('visit_count'));

        if ($visitsBySlug->isEmpty()) {
            return collect();
        }

        $insightsBySlug = Insight::query()
            ->with(['categoryRelation', 'authors.user'])
            ->published()
            ->whereIn('slug', $visitsBySlug->keys()->all())
            ->get()
            ->keyBy('slug');

        return $visitsBySlug
            ->map(function (int $visitCount, string $slug) use ($insightsBySlug): ?Insight {
                $insight = $insightsBySlug->get($slug);

                if ($insight) {
                    $insight->setAttribute('visit_count', $visitCount);
                }

                return $insight;
            })
            ->filter()
            ->sort(fn (Insight $a, Insight $b): int => ($b->visit_count <=> $a->visit_count) ?: ($a->id <=> $b->id))
            ->take(5)
            ->values();
    }

    private function popularTags(): Collection
    {
        return Tag::query()
            ->select('tags.*')
            ->selectSub(function ($query) {
                $query
                    ->from('insight_tag')
                    ->join('insights', 'insights.id', '=', 'insight_tag.insight_id')
                    ->whereColumn('insight_tag.tag_id', 'tags.id')
                    ->where('insights.status', 'published')
                    ->whereNotNull('insights.published_at')
                    ->where('insights.published_at', '<=', now())
                    ->selectRaw('count(*)');
            }, 'published_insights_count')
            ->whereExists(function ($query) {
                $query
                    ->from('insight_tag')
                    ->join('insights', 'insights.id', '=', 'insight_tag.insight_id')
                    ->whereColumn('insight_tag.tag_id', 'tags.id')
                    ->where('insights.status', 'published')
                    ->whereNotNull('insights.published_at')
                    ->where('insights.published_at', '<=', now());
            })
            ->orderByDesc('published_insights_count')
            ->orderBy('name')
            ->take(12)
            ->get();
    }

    private function editorialContributors(): Collection
    {
        return Author::query()
            ->visibleInContributorSection()
            ->whereNotNull('slug')
            ->withCount([
                'insights as published_insights_count' => fn ($query) => $query->published(),
            ])
            ->orderByDesc('published_insights_count')
            ->orderByRaw('CASE WHEN sort_order IS NULL THEN 1 ELSE 0 END')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->take(10)
            ->get();
    }

    private function resolveInsightCategory(Collection $categories, array $aliases): ?InsightCategory
    {
        $normalizedAliases = collect($aliases)
            ->map(fn (string $alias): string => $this->normalizeCategoryName($alias))
            ->filter()
            ->values();

        return $categories->first(function (InsightCategory $category) use ($normalizedAliases): bool {
            $name = $this->normalizeCategoryName($category->name);
            $slug = $this->normalizeCategoryName($category->slug);

            return $normalizedAliases->contains($name)
                || $normalizedAliases->contains($slug)
                || $normalizedAliases->contains(fn (string $alias): bool => Str::contains($name, $alias) || Str::contains($slug, $alias));
        });
    }

    public function legacyCategoryDestination(Request $request): ?string
    {
        $category = $request->query('category');
        if (! is_string($category) || $category === ''
            || filled($request->query('author')) || filled($request->query('tag'))
            || filled($request->query('bidang')) || filled($request->query('q')) || $request->boolean('featured')) {
            return null;
        }

        $slug = $this->categoryPageSlug($category);
        if ($slug === null) {
            return null;
        }

        $parameters = ['categorySlug' => $slug];
        if ((int) $request->query('page', 1) > 1) {
            $parameters['page'] = (int) $request->query('page');
        }

        return route('insights.categories.show', $parameters, false);
    }

    private function categoryPageSlug(string $category): ?string
    {
        $normalizedCategory = $this->normalizeCategoryName($category);

        foreach (self::CATEGORY_PAGES as $slug => $definition) {
            $aliases = collect([$slug, $definition['name'], ...$definition['aliases']])
                ->map(fn (string $value): string => $this->normalizeCategoryName($value));

            if ($aliases->contains($normalizedCategory)) {
                return $slug;
            }
        }

        return null;
    }

    private function normalizeCategoryName(?string $value): string
    {
        return Str::of((string) $value)
            ->lower()
            ->replace('&', ' and ')
            ->replace('-', ' ')
            ->replace('_', ' ')
            ->squish()
            ->toString();
    }
}
