<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_fields', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('insight_legal_field', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insight_id')->constrained()->cascadeOnDelete();
            $table->foreignId('legal_field_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['insight_id', 'legal_field_id']);
        });

        // Nonaktif sampai klasifikasi tulisan disetujui.
        foreach ([
            'tata-negara' => 'Tata Negara',
            'pemilu' => 'Pemilu',
            'pidana' => 'Pidana',
            'bisnis' => 'Bisnis',
            'data-teknologi' => 'Data & Teknologi',
        ] as $slug => $name) {
            DB::table('legal_fields')->insert([
                'name' => $name,
                'slug' => $slug,
                'sort_order' => DB::table('legal_fields')->count() + 1,
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('insight_legal_field');
        Schema::dropIfExists('legal_fields');
    }
};
