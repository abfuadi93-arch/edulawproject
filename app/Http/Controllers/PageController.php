<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Insight;
use App\Models\Multimedia;
use App\Models\Program;
use App\Models\SiteMetric;
use App\Support\EdulawSite;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        $profilePriority = [
            'director' => 1,
            'manager' => 2,
            'team' => 3,
        ];

        $technicalProfile = function (Author $author): bool {
            $position = Str::of((string) $author->position)
                ->lower()
                ->squish()
                ->toString();
            $name = Str::of((string) $author->name)
                ->lower()
                ->squish()
                ->toString();

            return in_array($position, ['admin', 'superadmin', 'user'], true)
                || in_array($name, ['redaksi edulaw', 'super admin'], true);
        };

        $profiles = Author::query()
            ->with('user')
            ->where('is_active', true)
            ->when(
                Schema::hasColumn('authors', 'sort_order'),
                fn ($query) => $query
                    ->orderByRaw('CASE WHEN sort_order IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('sort_order')
            )
            ->orderBy('name')
            ->get()
            ->reject($technicalProfile)
            ->sortBy(function (Author $author) use ($profilePriority): string {
                $role = $author->profile_role_key ?: 'team';
                $priority = $profilePriority[$role] ?? $profilePriority['team'];
                $sortOrder = $author->sort_order ?? 999999;

                return sprintf('%02d-%06d-%s', $priority, $sortOrder, $author->name);
            })
            ->unique(fn (Author $author): string => $this->profileLookupKey($author->name))
            ->values();
        // Kelompok penulis dan peneliti baru tampil setelah punya tulisan yang terbit.
        // Pimpinan, manajer, dan tim operasional tampil tanpa syarat ini.
        $contributorIds = Author::query()->withPublicContribution()->pluck('id')->all();
        $organizationProfiles = $profiles
            ->filter(fn (Author $author): bool => $author->show_in_organization !== false)
            ->filter(fn (Author $author): bool => ! $this->needsPublishedWork($author) || in_array($author->id, $contributorIds, true))
            ->values();

        return view('pages.about', [
            'aboutHero' => EdulawSite::block('about.hero'),
            'insightCount' => Insight::query()->published()->count(),
            'programCount' => Program::publicCount(),
            'multimediaCount' => Multimedia::query()->published()->count(),
            'participantCount' => SiteMetric::publicValue(SiteMetric::PARTICIPANTS),
            'aboutWhy' => EdulawSite::block('about.why'),
            'aboutFocusIntro' => EdulawSite::block('about.focus_intro'),
            'aboutFocusAreas' => EdulawSite::blocks('about.focus'),
            'aboutTimelineIntro' => EdulawSite::block('about.timeline_intro'),
            'aboutTimeline' => EdulawSite::blocks('about.timeline'),
            'aboutTimelineMeta' => EdulawSite::blocks('about.timeline_meta'),
            'aboutProfiles' => $profiles
                ->keyBy(fn (Author $author): string => $this->profileLookupKey($author->name)),
            'aboutProfilesByRole' => $profiles
                ->groupBy(fn (Author $author): string => $author->profile_role_key ?: 'team')
                ->map(fn ($profiles) => $profiles->values()),
            'aboutOrganizationProfilesByRole' => $organizationProfiles
                ->groupBy(fn (Author $author): string => $author->profile_role_key ?: 'team')
                ->map(fn ($profiles) => $profiles->values()),
            'sharedCta' => EdulawSite::block('shared.cta'),
        ]);
    }

    private function needsPublishedWork(Author $author): bool
    {
        if (($author->profile_role_key ?: 'team') !== 'team') {
            return false;
        }

        $group = Author::canonicalOrganizationGroup($author->organization_group)
            ?? Author::inferOrganizationGroup($author->position, $author->name);

        return ! in_array($group, ['creative_operations', 'speaker_moderator'], true);
    }

    private function profileLookupKey(string $name): string
    {
        return Str::of($name)
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/i', ' ')
            ->squish()
            ->toString();
    }
}
