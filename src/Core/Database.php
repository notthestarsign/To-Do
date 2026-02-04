<?php
// src/Core/Database.php

namespace App\Core;

class Database {
    private static $pdo = null;

    public static function getConnection(): \PDO {
        if (self::$pdo === null) {
            $dsn = "mysql:host=" . $_ENV['DB_HOST'] . ";port=" . $_ENV['DB_PORT'] .
                   ";dbname=" . $_ENV['DB_NAME'] . ";charset=utf8mb4";

            self::$pdo = new \PDO(
                $dsn,
                $_ENV['DB_USER'],
                $_ENV['DB_PASS'],
                [
                    \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        }

        return self::$pdo;
    }
}