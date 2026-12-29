<?php

namespace App\Support;

use App\Models\Opportunity;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class ExpiredOpportunities
{
    /**
     * Menutup peluang yang tenggatnya sudah lewat, sekali untuk setiap hari WIB.
     * Dipicu kunjungan pertama hari itu agar tidak bergantung pada cron server.
     */
    public static function closeOncePerDay(): void
    {
        $key = 'opportunities.expired-closed.'.OpportunityDeadline::today()->toDateString();

        try {
            if (Cache::add($key, true, now()->addDays(2))) {
                self::close();
            }
        } catch (Throwable $exception) {
            rescue(fn () => Cache::forget($key), report: false);
            report($exception);
        }
    }

    /** Hari tenggat masih terhitung buka; peluang tanpa tenggat tidak disentuh. */
    public static function close(): int
    {
        return Opportunity::query()
            ->open()
            ->whereNotNull('deadline')
            ->whereDate('deadline', '<', OpportunityDeadline::today()->toDateString())
            ->get()
            ->each(fn (Opportunity $opportunity) => $opportunity->update(['status' => 'closed']))
            ->count();
    }
}
