<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

/**
 * Conexion PDO unica (singleton) a la base de datos MySQL.
 */
final class Database
{
    private static ?PDO $instance = null;

    public static function connection(): PDO
    {
        if (self::$instance === null) {
            $host = (string) env('DB_HOST', 'localhost');
            $port = (string) env('DB_PORT', '3306');
            $name = (string) env('DB_NAME', '');
            $user = (string) env('DB_USER', '');
            $pass = (string) env('DB_PASS', '');

            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

            try {
                self::$instance = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                if (APP_ENV !== 'production') {
                    throw $e;
                }
                http_response_code(500);
                echo 'No fue posible conectar a la base de datos. Verifica la configuracion en tu archivo .env.';
                exit;
            }
        }

        return self::$instance;
    }
}
