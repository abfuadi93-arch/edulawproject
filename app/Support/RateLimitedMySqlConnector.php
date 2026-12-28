<?php

namespace App\Support;

use Exception;
use Illuminate\Database\Connectors\MySqlConnector;
use Illuminate\Support\Sleep;

/**
 * Hostinger membatasi 20 koneksi MySQL baru per detik untuk satu paket hosting.
 * Koneksi yang ditolak karena batas itu dicoba lagi sebentar, bukan langsung menjadi galat 500.
 */
class RateLimitedMySqlConnector extends MySqlConnector
{
    private const RETRY_DELAYS_MS = [250, 500, 1000];

    public function createConnection($dsn, array $config, array $options)
    {
        foreach (self::RETRY_DELAYS_MS as $delay) {
            try {
                return parent::createConnection($dsn, $config, $options);
            } catch (Exception $exception) {
                if (! str_contains($exception->getMessage(), '[2002] Operation not permitted')) {
                    throw $exception;
                }

                // Jeda diacak agar permintaan yang bersamaan tidak mencoba lagi serentak.
                Sleep::for($delay + random_int(0, 200))->milliseconds();
            }
        }

        return parent::createConnection($dsn, $config, $options);
    }
}
