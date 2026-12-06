<?php

declare(strict_types=1);

namespace App\Core;

final class Application
{
    private Router $router;
    private Request $request;

    public function __construct(?Request $request = null, ?Router $router = null)
    {
        $this->request = $request ?? Request::capture();
        $this->router = $router ?? new Router();
    }

    public function loadRoutes(string $routesFile): void
    {
        $registrar = require $routesFile;

        if (is_callable($registrar)) {
            $registrar($this->router);
        }
    }

    public function run(): void
    {
        $this->router->dispatch($this->request);
    }
}
