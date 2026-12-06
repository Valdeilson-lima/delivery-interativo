<?php

declare(strict_types=1);

namespace App\Core;

final class Config
{
    /**
     * @var array<string, mixed>|null
     */
    private static ?array $items = null;

    /**
     * @var array<string, mixed>|null
     */
    private static ?array $databaseItems = null;

    /**
     * Carrega as configurações do arquivo config/app.php.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        if (self::$items === null) {
            $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
            $loaded = is_file($path) ? require $path : [];
            self::$items = is_array($loaded) ? $loaded : [];
        }

        return self::$items;
    }

    /**
     * Carrega as configurações do banco de dados de config/database.php.
     *
     * @return array<string, mixed>
     */
    public static function database(): array
    {
        if (self::$databaseItems === null) {
            $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
            $loaded = is_file($path) ? require $path : [];
            self::$databaseItems = is_array($loaded) ? $loaded : [];
        }

        return self::$databaseItems;
    }

    /**
     * Retorna uma configuração usando notação com ponto (ex: estabelecimento.endereco).
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::all();

        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}
