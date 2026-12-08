<?php

declare(strict_types=1);

return [
    'access_token' => (string) (getenv('MERCADOPAGO_ACCESS_TOKEN') ?: ''),
];
