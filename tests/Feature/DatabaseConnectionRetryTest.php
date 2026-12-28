<?php

use App\Support\RateLimitedMySqlConnector;
use Illuminate\Support\Sleep;

function connectorFailing(int $times, string $message): RateLimitedMySqlConnector
{
    return new class($times, $message) extends RateLimitedMySqlConnector
    {
        public int $attempts = 0;

        public function __construct(private int $times, private string $message) {}

        protected function createPdoConnection($dsn, $username, #[SensitiveParameter] $password, $options)
        {
            if (++$this->attempts <= $this->times) {
                throw new PDOException($this->message);
            }

            return new PDO('sqlite::memory:');
        }
    };
}

beforeEach(fn () => Sleep::fake());

test('a connection refused by the hosting rate limit is retried', function () {
    $connector = connectorFailing(2, 'SQLSTATE[HY000] [2002] Operation not permitted');

    expect($connector->createConnection('x', [], []))->toBeInstanceOf(PDO::class)
        ->and($connector->attempts)->toBe(3);
    Sleep::assertSleptTimes(2);
});

test('it gives up after the last retry', function () {
    $connector = connectorFailing(99, 'SQLSTATE[HY000] [2002] Operation not permitted');

    expect(fn () => $connector->createConnection('x', [], []))->toThrow(PDOException::class)
        ->and($connector->attempts)->toBe(4);
});

test('other failures are not delayed', function () {
    $connector = connectorFailing(99, 'SQLSTATE[HY000] [1045] Access denied');

    expect(fn () => $connector->createConnection('x', [], []))->toThrow(PDOException::class)
        ->and($connector->attempts)->toBe(1);
    Sleep::assertNeverSlept();
});

test('mysql connections use the retrying connector', function () {
    expect(app('db.connector.mysql'))->toBeInstanceOf(RateLimitedMySqlConnector::class);
});
