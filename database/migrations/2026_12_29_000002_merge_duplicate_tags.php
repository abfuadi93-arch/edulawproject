<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Tag kembar digabung ke satu tag; semua artikel dan publikasinya ikut berpindah. */
return new class extends Migration
{
    private const MERGES = [
        'kepastian-hukum-2' => 'kepastian-hukum',
        'peraturan-perundang-undangan-2' => 'peraturan-perundang-undangan',
        'tap-mpr-2' => 'tap-mpr',
        'mpr-ri' => 'mpr',
        'tatib-mpr' => 'tata-tertib-mpr',
        'artificial-intelligence' => 'kecerdasan-buatan',
        'hukum-pasar-modal' => 'pasar-modal',
        'pidana' => 'hukum-pidana',
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::MERGES as $from => $to) {
                $ids = DB::table('tags')->whereIn('slug', [$from, $to])->pluck('id', 'slug');

                if ($ids->count() !== 2) {
                    continue;
                }

                foreach (['insight_tag' => 'insight_id', 'publication_tag' => 'publication_id'] as $table => $owner) {
                    $already = DB::table($table)->where('tag_id', $ids[$to])->pluck($owner);

                    DB::table($table)->where('tag_id', $ids[$from])->whereNotIn($owner, $already)->update(['tag_id' => $ids[$to]]);
                    DB::table($table)->where('tag_id', $ids[$from])->delete();
                }

                DB::table('tags')->where('id', $ids[$from])->delete();
            }

            DB::table('tags')->where('slug', 'tap-mpr')->update(['name' => 'TAP MPR']);
        });
    }

    public function down(): void
    {
        // Penggabungan tidak dibalik; tag dapat dibuat lagi di admin.
    }
};
