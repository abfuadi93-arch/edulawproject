<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Satukan dua profil Fadila Sharfina ke profil yang tertaut dengan akunnya. */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $old = DB::table('authors')->where('slug', 'fadila-sharfina')->first();
            $kept = DB::table('authors')->where('slug', 'fadila-sharfina-2')->first();

            if (! $old || ! $kept || $old->name !== $kept->name || $old->user_id !== null || $kept->user_id === null) {
                return;
            }

            foreach (['author_insight' => 'insight_id', 'author_publication' => 'publication_id'] as $table => $key) {
                $alreadyLinked = DB::table($table)->where('author_id', $kept->id)->pluck($key);

                DB::table($table)->where('author_id', $old->id)->whereNotIn($key, $alreadyLinked)->update(['author_id' => $kept->id]);
            }

            // Profil lama hanya dinonaktifkan agar masih dapat diperiksa di admin.
            DB::table('authors')->where('id', $old->id)->update([
                'slug' => 'fadila-sharfina-arsip',
                'is_active' => false,
                'show_in_organization' => false,
                'show_in_contributor_section' => false,
                'updated_at' => now(),
            ]);
            DB::table('authors')->where('id', $kept->id)->update([
                'slug' => 'fadila-sharfina',
                'show_in_organization' => $old->show_in_organization,
                'show_in_contributor_section' => $old->show_in_contributor_section,
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        // Penggabungan tulisan tidak dibalik secara otomatis.
    }
};
