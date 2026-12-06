<?php

declare(strict_types=1);

$composerAutoload = __DIR__ . '/vendor/autoload.php';

if (is_file($composerAutoload)) {
    require_once $composerAutoload;
    return;
}

require_once __DIR__ . '/app/Core/Autoloader.php';

$autoloader = new \App\Core\Autoloader();

$composerJsonPath = __DIR__ . '/composer.json';
$psr4Map = ['App\\' => 'app/'];

if (is_file($composerJsonPath)) {
    $composerData = json_decode((string) file_get_contents($composerJsonPath), true);
    if (isset($composerData['autoload']['psr-4']) && is_array($composerData['autoload']['psr-4'])) {
        $psr4Map = $composerData['autoload']['psr-4'];
    }
}

foreach ($psr4Map as $namespacePrefix => $directories) {
    foreach ((array) $directories as $directory) {
        $autoloader->addNamespace(
            (string) $namespacePrefix,
            __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $directory)
        );
    }
}

$autoloader->register();
