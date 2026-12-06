<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX_NAME = 'insights_fulltext_index';

    public function up(): void
    {
        if (! $this->supportsFullText()) {
            return;
        }

        Schema::table('insights', function (Blueprint $table): void {
            $table->fullText(['title', 'excerpt', 'content'], self::INDEX_NAME);
        });
    }

    public function down(): void
    {
        if (! $this->supportsFullText() || ! $this->hasIndex()) {
            return;
        }

        Schema::table('insights', function (Blueprint $table): void {
            $table->dropFullText(self::INDEX_NAME);
        });
    }

    private function supportsFullText(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function hasIndex(): bool
    {
        return collect(Schema::getIndexes('insights'))
            ->contains(fn (array $index): bool => ($index['name'] ?? null) === self::INDEX_NAME);
    }
};
