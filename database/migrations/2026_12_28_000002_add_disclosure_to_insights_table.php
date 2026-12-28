<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('insights', 'disclosure')) {
            return;
        }

        Schema::table('insights', function (Blueprint $table): void {
            $table->text('disclosure')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('insights', function (Blueprint $table): void {
            $table->dropColumn('disclosure');
        });
    }
};
