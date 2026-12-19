<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $cfg = Config::database();

        $timezone = (string) ($cfg['timezone'] ?? 'America/Sao_Paulo');
        date_default_timezone_set($timezone);

        $driver = (string) ($cfg['driver'] ?? 'pgsql');
        $host = (string) ($cfg['host'] ?? '127.0.0.1');
        $port = (int) ($cfg['port'] ?? 5432);
        $database = (string) ($cfg['database'] ?? 'delivery-interativo');
        $username = (string) ($cfg['username'] ?? 'postgres');
        $password = (string) ($cfg['password'] ?? '');

        $dsn = sprintf('%s:host=%s;port=%d;dbname=%s', $driver, $host, $port, $database);

        try {
            self::$connection = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            if ($driver === 'pgsql') {
                self::$connection->exec('SET search_path TO public');
                $stmtTz = self::$connection->prepare("SELECT set_config('TimeZone', :tz, false)");
                $stmtTz->execute([':tz' => $timezone]);
            }
        } catch (PDOException $e) {
            error_log('Erro de conexão PostgreSQL: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível conectar ao banco de dados PostgreSQL.', 0, $e);
        }

        return self::$connection;
    }

    public static function reset(): void
    {
        self::$connection = null;
    }
}
