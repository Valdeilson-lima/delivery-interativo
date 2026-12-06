<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Carregador automático de classes compatível com a especificação PSR-4.
 */
final class Autoloader
{
    /**
     * Mapeamento de prefixos de namespace para diretórios base.
     *
     * @var array<string, list<string>>
     */
    private array $prefixes = [];

    /**
     * Registra o autoloader na pilha SPL do PHP.
     */
    public function register(): void
    {
        spl_autoload_register([$this, 'loadClass']);
    }

    /**
     * Adiciona um diretório base para um prefixo de namespace.
     */
    public function addNamespace(string $prefix, string $baseDir, bool $prepend = false): void
    {
        $prefix = trim($prefix, '\\') . '\\';
        $baseDir = rtrim($baseDir, DIRECTORY_SEPARATOR . '/') . DIRECTORY_SEPARATOR;

        if (!isset($this->prefixes[$prefix])) {
            $this->prefixes[$prefix] = [];
        }

        if ($prepend) {
            array_unshift($this->prefixes[$prefix], $baseDir);
        } else {
            $this->prefixes[$prefix][] = $baseDir;
        }
    }

    /**
     * Carrega o arquivo da classe correspondente ao nome totalmente qualificado.
     */
    public function loadClass(string $class): bool
    {
        $prefix = $class;

        while (false !== ($pos = strrpos($prefix, '\\'))) {
            $prefix = substr($class, 0, $pos + 1);
            $relativeClass = substr($class, $pos + 1);

            if ($this->loadMappedFile($prefix, $relativeClass)) {
                return true;
            }

            $prefix = rtrim($prefix, '\\');
        }

        return false;
    }

    /**
     * Tenta carregar o arquivo mapeado para o prefixo e classe relativa.
     */
    private function loadMappedFile(string $prefix, string $relativeClass): bool
    {
        if (!isset($this->prefixes[$prefix])) {
            return false;
        }

        foreach ($this->prefixes[$prefix] as $baseDir) {
            $file = $baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

            if ($this->requireFile($file)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Inclui o arquivo caso exista no sistema de arquivos.
     */
    private function requireFile(string $file): bool
    {
        if (is_file($file)) {
            require $file;
            return true;
        }

        return false;
    }
}
