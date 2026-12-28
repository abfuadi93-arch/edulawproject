<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SummarizeErrors extends Command
{
    protected $signature = 'edulaw:errors {--days=7 : Rentang hari yang dirangkum}';

    protected $description = 'Rangkum galat di log menurut jenisnya, tanpa data pribadi';

    public function handle(): int
    {
        $since = now()->subDays(max(1, (int) $this->option('days')))->format('Y-m-d H:i:s');
        $groups = [];

        foreach (glob(storage_path('logs/laravel*.log')) ?: [] as $path) {
            $file = fopen($path, 'r');

            while ($file && ($line = fgets($file)) !== false) {
                if (! preg_match('/^\[(\d{4}-\d\d-\d\d[ T]\d\d:\d\d:\d\d)[^\]]*\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.*)$/', $line, $match)) {
                    continue;
                }

                $time = str_replace('T', ' ', $match[1]);

                if ($time < $since) {
                    continue;
                }

                $message = self::sanitize($match[3]);
                $groups[$message]['total'] = ($groups[$message]['total'] ?? 0) + 1;
                $groups[$message]['last'] = max($groups[$message]['last'] ?? '', $time);
            }

            if ($file) {
                fclose($file);
            }
        }

        if ($groups === []) {
            $this->info('Tidak ada galat yang tercatat dalam rentang ini.');

            return self::SUCCESS;
        }

        uasort($groups, fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        foreach (array_slice($groups, 0, 15, true) as $message => $group) {
            $this->line("{$group['total']}x | terakhir {$group['last']} | {$message}");
        }

        return self::SUCCESS;
    }

    /** Buang nilai kueri, alamat, dan isian pengunjung; sisakan jenis galatnya. */
    public static function sanitize(string $message): string
    {
        $message = preg_split('/ \{"|\(Connection:|\(SQL:/', $message)[0];
        $message = preg_replace([
            '/[\w.+-]+@[\w-]+(\.[\w-]+)+/',
            '~https?://\S+~',
            '~(/[\w.-]+){2,}/~',
            '/([\'"`])(?:(?!\1).)*\1/',
            '/\b(?:\d{1,3}\.){3}\d{1,3}\b/',
            '/(?<![\[\d])\d{5,}/',
        ], ['[surel]', '[tautan]', '', '[nilai]', '[ip]', '[angka]'], $message);

        return Str::limit(Str::squish((string) $message), 200);
    }
}
