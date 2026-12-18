<?php

declare(strict_types=1);

namespace Velox;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(int $attempts = 10): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $config = require dirname(__DIR__) . '/config/database.php';

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        $last = null;

        for ($i = 1; $i <= $attempts; $i++) {
            try {
                self::$connection = new PDO($dsn, $config['username'], $config['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 12,
                ]);

                return self::$connection;
            } catch (PDOException $exception) {
                $last = $exception;
                self::$connection = null;
                usleep(400000);
            }
        }

        throw new RuntimeException(
            'Database connection failed: ' . ($last?->getMessage() ?? 'unknown error'),
            (int) ($last?->getCode() ?? 0),
            $last
        );
    }

    public static function reset(): void
    {
        self::$connection = null;
    }
}
