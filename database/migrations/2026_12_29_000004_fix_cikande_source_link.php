<?php

use App\Models\Insight;
use App\Services\InsightRevisionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Dua koreksi pada artikel Dana Desa, disetujui 29 Desember 2026:
 * tautan sumber yang berisi judul berita, dan narasi wartawan yang ditulis sebagai kutipan langsung.
 */
return new class extends Migration
{
    private const SLUG = 'pemangkasan-dana-desa-untuk-kopdes-membaca-pergeseran-prioritas-pembangunan-desa';

    private const CORRECTIONS = [
        '~href="https?://Dana(?:%20| )Desa(?:%20| )Dipangkas[^"]*"~' => 'href="https://minakonews.com/dana-desa-dipangkas-80-untuk-kdmp-pembangunan-desa-terhenti-di-banyak-wilayah/"',
        '~mengungkap (?:“|&ldquo;|"|&quot;)(Dana Desa yang biasanya mencapai Rp1,8 miliar kini hanya tersisa Rp372 juta\.)(?:”|&rdquo;|"|&quot;)~u' => 'mengungkap bahwa $1',
    ];

    public function up(): void
    {
        $insight = Insight::query()->where('slug', self::SLUG)->first();
        $content = preg_replace(array_keys(self::CORRECTIONS), array_values(self::CORRECTIONS), (string) $insight?->content);

        if (! $insight || $content === null || $content === $insight->content) {
            return;
        }

        DB::transaction(function () use ($insight, $content): void {
            app(InsightRevisionService::class)->capture($insight);
            DB::table('insights')->where('id', $insight->id)->update(['content' => $content]);
        });
    }

    public function down(): void
    {
        // Versi lama dapat dipulihkan dari riwayat artikel di admin.
    }
};
