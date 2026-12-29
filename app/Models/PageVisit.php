<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class PageVisit extends Model
{
    protected $fillable = [
        'visitor_id',
        'ip_hash',
        'method',
        'path',
        'full_url',
        'route_name',
        'status_code',
        'referrer',
        'user_agent',
        'visited_at',
    ];

    protected $casts = [
        'visited_at' => 'datetime',
    ];

    /** Halaman daftar yang tautan filternya banyak dibuka robot. */
    private const LISTING_ROUTES = ['insights.index', 'insights.category', 'publications.index', 'programs.index', 'programs.archive', 'opportunities.index', 'multimedia.index', 'search.index'];

    /** Parameter kampanye dan nomor halaman tetap dihitung sebagai kunjungan biasa. */
    private const PLAIN_PARAMETERS = ['utm_', 'fbclid=', 'gclid=', 'page='];

    /** Kunjungan pembaca: tanpa halaman daftar yang dibuka lewat tautan filter. */
    public function scopeAudience(Builder $query): Builder
    {
        return $query->where('status_code', 200)->whereNot(fn (Builder $visits) => self::filterLinks($visits));
    }

    public function scopeFromFilterLinks(Builder $query): Builder
    {
        return $query->where('status_code', 200)->where(fn (Builder $visits) => self::filterLinks($visits));
    }

    private static function filterLinks(Builder $query): void
    {
        $query->whereNotNull('route_name')
            ->whereIn('route_name', self::LISTING_ROUTES)
            ->where('full_url', 'like', '%?%');

        foreach (self::PLAIN_PARAMETERS as $parameter) {
            $query->where('full_url', 'not like', '%'.$parameter.'%');
        }
    }

    public function scopeSince(Builder $query, Carbon $date): Builder
    {
        return $query->where('visited_at', '>=', $date);
    }
}
