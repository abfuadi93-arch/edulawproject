<?php

namespace App\Console\Commands;

use App\Enums\ArticleType;
use App\Models\Insight;
use App\Models\LegalField;
use App\Models\Tag;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApplyLegalFieldClassification extends Command
{
    protected $signature = 'edulaw:apply-legal-fields
        {csv : Berkas CSV klasifikasi yang sudah ditinjau}
        {--write : Simpan hasilnya; tanpa opsi ini perintah hanya menampilkan simulasi}';

    protected $description = 'Terapkan bidang, serta jenis dan tag bila kolomnya ada, dari baris CSV yang kolom "disetujui"-nya berisi "ya".';

    public function handle(): int
    {
        $path = (string) $this->argument('csv');
        $handle = is_file($path) ? fopen($path, 'r') : false;

        if ($handle === false) {
            $this->error("Berkas tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $header = array_map(
            fn ($column): string => trim(str_replace("\u{FEFF}", '', (string) $column), ' "'),
            fgetcsv($handle, escape: '') ?: [],
        );

        if (array_diff(['slug', 'usulan_bidang', 'disetujui'], $header) !== []) {
            fclose($handle);
            $this->error('CSV harus memiliki kolom slug, usulan_bidang, dan disetujui.');

            return self::FAILURE;
        }

        $fields = LegalField::query()->pluck('id', 'name')->mapWithKeys(fn (int $id, string $name): array => [Str::lower($name) => $id]);
        $hasTypes = in_array('jenis', $header, true);
        $hasTags = in_array('tag', $header, true);
        $assignments = [];
        $errors = [];
        $skipped = 0;

        while (($values = fgetcsv($handle, escape: '')) !== false) {
            if (count($values) !== count($header)) {
                $errors[] = 'Jumlah kolom tidak sesuai: '.Str::limit(implode(', ', $values), 80);

                continue;
            }

            $row = array_combine($header, $values);

            if (Str::lower(trim((string) $row['disetujui'])) !== 'ya' || trim((string) $row['usulan_bidang']) === 'TIDAK COCOK') {
                $skipped++;

                continue;
            }

            $names = collect(explode(';', (string) $row['usulan_bidang']))->map(fn (string $name): string => trim($name))->filter();
            $unknown = $names->reject(fn (string $name): bool => $fields->has(Str::lower($name)));
            $insight = Insight::query()->where('slug', trim((string) $row['slug']))->first();
            $type = $hasTypes ? ArticleType::fromLabel((string) $row['jenis']) : null;
            $tags = $hasTags ? collect(explode(';', (string) $row['tag']))->map(fn (string $name): string => trim($name))->filter()->unique()->values() : null;

            if ($hasTypes && ! $type) {
                $errors[] = "{$row['slug']}: jenis tidak dikenal ({$row['jenis']})";
            } elseif (($names->isEmpty() && $type !== ArticleType::Reflection) || $unknown->isNotEmpty()) {
                $errors[] = "{$row['slug']}: bidang tidak dikenal ({$unknown->join(', ')})";
            } elseif (! $insight) {
                $errors[] = "{$row['slug']}: tulisan tidak ditemukan";
            } else {
                $assignments[] = [$insight, $names->map(fn (string $name): int => $fields[Str::lower($name)])->all(), $type, $tags];
            }
        }

        fclose($handle);

        foreach ($errors as $error) {
            $this->warn($error);
        }

        if ($this->option('write')) {
            DB::transaction(function () use ($assignments): void {
                foreach ($assignments as [$insight, $ids, $type, $tags]) {
                    $insight->legalFields()->sync($ids);

                    if ($type) {
                        // Klasifikasi bukan perubahan isi, jadi tanggal pembaruan artikel dipertahankan.
                        Insight::withoutTimestamps(fn () => $insight->update(['article_type' => $type]));
                    }

                    if ($tags?->isNotEmpty()) {
                        $insight->tags()->sync($tags->map(fn (string $name): int => $this->tagId($name))->all());
                    }
                }
            });
        }

        $this->info(($this->option('write') ? 'Diterapkan: ' : 'Simulasi, akan diterapkan: ').count($assignments).". Dilewati: {$skipped}. Bermasalah: ".count($errors).'.');

        return $errors === [] ? self::SUCCESS : self::FAILURE;
    }

    private function tagId(string $name): int
    {
        $tag = Tag::query()->whereRaw('LOWER(name) = ?', [Str::lower($name)])->orderBy('id')->first()
            ?? Tag::query()->firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);

        return $tag->getKey();
    }
}
