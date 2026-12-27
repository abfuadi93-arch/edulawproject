<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const RENAMED = [
        'tata-negara' => ['Tata Negara', 'Tata Negara dan Administrasi'],
        'bisnis' => ['Bisnis', 'Bisnis dan Persaingan'],
        'data-teknologi' => ['Data & Teknologi', 'Teknologi dan Data'],
    ];

    private const ADDED = [
        'hukum-internasional' => 'Hukum Internasional',
        'teori-peradilan' => 'Teori dan Peradilan',
        'perdata-ketenagakerjaan' => 'Perdata dan Ketenagakerjaan',
    ];

    public function up(): void
    {
        Schema::table('insights', function (Blueprint $table) {
            $table->string('article_type', 30)->nullable()->index();
        });

        foreach (self::RENAMED as $slug => [$old, $new]) {
            DB::table('legal_fields')->where('slug', $slug)->where('name', $old)->update(['name' => $new, 'updated_at' => now()]);
        }

        // Tetap nonaktif sampai klasifikasi diterapkan dan bidang diaktifkan di admin.
        foreach (self::ADDED as $slug => $name) {
            DB::table('legal_fields')->insertOrIgnore([
                'name' => $name,
                'slug' => $slug,
                'sort_order' => (int) DB::table('legal_fields')->max('sort_order') + 1,
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('legal_fields')->whereIn('slug', array_keys(self::ADDED))->delete();

        foreach (self::RENAMED as $slug => [$old, $new]) {
            DB::table('legal_fields')->where('slug', $slug)->where('name', $new)->update(['name' => $old, 'updated_at' => now()]);
        }

        Schema::table('insights', function (Blueprint $table) {
            $table->dropIndex(['article_type']);
            $table->dropColumn('article_type');
        });
    }
};
