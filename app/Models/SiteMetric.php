<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class SiteMetric extends Model
{
    public const PARTICIPANTS = 'participants';

    protected $fillable = ['value', 'evidence_note', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::updating(function (SiteMetric $metric): void {
            $metric->updated_by = Auth::id();
        });
    }

    /** Nilai yang boleh tampil ke publik, atau null jika belum diaktifkan. */
    public static function publicValue(string $key): ?string
    {
        $value = static::query()->where('key', $key)->where('is_active', true)->value('value');

        return filled($value) ? trim((string) $value) : null;
    }
}
