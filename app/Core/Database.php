<?php

namespace App\Core;

use PDO;
use Throwable;

final class Database
{
    private static ?self $instance = null;

    private function __construct(public readonly PDO $pdo)
    {
    }

    public static function connect(): self
    {
        if (self::$instance === null) {
            $config = require dirname(__DIR__, 2) . '/config.php';
            $pdo = new PDO(
                "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4",
                $config['username'],
                $config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ],
            );
            self::$instance = new self($pdo);
        }

        return self::$instance;
    }

    public function table(string $table): Query
    {
        return new Query($this->pdo, $table);
    }

    public function transaction(callable $operation): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $operation();
        }

        $this->pdo->beginTransaction();
        try {
            $result = $operation();
            $this->pdo->commit();
            return $result;
        } catch (Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }
}
