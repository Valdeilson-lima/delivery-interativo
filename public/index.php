<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/autoload.php';

use App\Core\Application;

$app = new Application();
$app->loadRoutes(dirname(__DIR__) . '/routes/web.php');
$app->run();
