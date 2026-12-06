<?php

declare(strict_types=1);

return [
    'driver' => getenv('DB_DRIVER') ?: 'pgsql',
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => (int) (getenv('DB_PORT') ?: 5432),
    'database' => getenv('DB_DATABASE') ?: 'delivery-interativo',
    'username' => getenv('DB_USERNAME') ?: 'postgres',
    'password' => getenv('DB_PASSWORD') ?: '415263',
    'timezone' => 'America/Sao_Paulo',
];
