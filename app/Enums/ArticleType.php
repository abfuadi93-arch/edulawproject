<?php

namespace App\Enums;

/** Jenis tulisan. Berbeda dari ArticleFormat, yang menandai panjang tulisan. */
enum ArticleType: string
{
    case Analysis = 'analisis';
    case Basics = 'dasar-hukum';
    case RegulatoryUpdate = 'pembaruan-regulasi';
    case DecisionReview = 'ulasan-putusan';
    case HearingReport = 'liputan-sidang';
    case Reflection = 'refleksi';

    public function label(): string
    {
        return match ($this) {
            self::Analysis => 'Analisis',
            self::Basics => 'Dasar Hukum',
            self::RegulatoryUpdate => 'Pembaruan Regulasi',
            self::DecisionReview => 'Ulasan Putusan',
            self::HearingReport => 'Liputan Sidang',
            self::Reflection => 'Refleksi',
        };
    }

    public static function options(): array
    {
        return array_column(array_map(fn (self $type): array => [$type->value, $type->label()], self::cases()), 1, 0);
    }

    public static function fromLabel(string $label): ?self
    {
        foreach (self::cases() as $type) {
            if (mb_strtolower($type->label()) === mb_strtolower(trim($label))) {
                return $type;
            }
        }

        return null;
    }
}
