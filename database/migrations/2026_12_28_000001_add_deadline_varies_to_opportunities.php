<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('opportunities', 'deadline_varies')) {
            return;
        }

        Schema::table('opportunities', function (Blueprint $table): void {
            $table->boolean('deadline_varies')->default(false)->after('deadline');
        });
    }

    public function down(): void
    {
        Schema::table('opportunities', function (Blueprint $table): void {
            $table->dropColumn('deadline_varies');
        });
    }
};
