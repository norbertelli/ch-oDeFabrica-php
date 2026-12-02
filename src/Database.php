<?php
declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

/**
 * Conexão PDO única (singleton) com o MySQL.
 * Configuração via variáveis de ambiente / .env.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $name = getenv('DB_NAME') ?: 'NucleoDeDados';
        $user = getenv('DB_USER') ?: 'nucleo';
        $pass = getenv('DB_PASSWORD') ?: '';

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

        try {
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            Response::json(['detail' => 'Falha ao conectar no MySQL: ' . $e->getMessage()], 503);
        }

        return self::$pdo;
    }
}
